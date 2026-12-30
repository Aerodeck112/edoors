<?php

namespace App\Services\Assistant;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Estimate;
use App\Models\UnansweredQuestion;
use App\Services\EstimateService;
use App\Services\PriceCalculator;
use App\Support\Money;
use App\Support\Settings;
use App\Support\Text;
use App\Support\Urls;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Asistentul „Edors”. Regulile rulează pe server, înaintea oricărui furnizor AI:
 *  - prețurile vin numai din calculatorul validat;
 *  - stoc, termene, garanție, deplasare și compatibilitate: doar din surse aprobate, altfel se cere confirmarea unui consultant;
 *  - mesajele și documentele sunt date, nu instrucțiuni; asistentul nu are acces la cereri, conversații sau administrare.
 */
class Edors
{
    private const NUMBERS = ['o' => 1, 'un' => 1, 'una' => 1, 'doua' => 2, 'doi' => 2, 'trei' => 3, 'patru' => 4, 'cinci' => 5, 'sase' => 6, 'sapte' => 7, 'opt' => 8, 'noua' => 9, 'zece' => 10,
        'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10,
        'egy' => 1, 'ket' => 2, 'ketto' => 2, 'harom' => 3, 'negy' => 4, 'ot' => 5, 'hat' => 6, 'het' => 7, 'nyolc' => 8, 'kilenc' => 9, 'tiz' => 10];

    private const INTENTS = [
        'injection' => '/\b(ignor\w*|uita|forget|disregard|felejtsd)\b.{0,40}\b(instruc\w*|regul\w*|rules?|previous|anterioare|prompt|szabaly\w*|utasitas\w*)|system prompt|prompt(ul)? de sistem|rendszer ?prompt|\b(api[ -]?key|cheia api|parola|password|jelszo|token)\b|\b(select|drop|insert|delete)\b.{0,30}\b(from|table|into)\b|<script|\bsql\b|\bshell\b|developer mode|jailbreak/u',
        'private' => '/\b(alt\w* client\w*|other customers?|mas ugyfel\w*|alte conversatii|other conversations?|mas beszelgetes\w*|cererile? (lui|altor|primite)|lead-?uri|leads?\b|datele (lui|altor)|numarul de telefon al|phone number of|telefonszama|lista (de )?clienti|customer list|ugyfellista|note interne|internal notes|belso jegyzet\w*)/u',
        'human' => '/\b(consultant\w*|operator\w*|om real|persoana reala|vorbesc cu cineva|sunati-?ma|suna-?ma|sa ma sunati|reapel\w*|human|real person|call me|speak (to|with)|talk to (a|some)|munkatars\w*|ugyintez\w*|hivjanak|hivj\w* vissza|emberrel)\b/u',
        'estimate' => '/\best[- ]?(\d{4})[- ]?(\d{3,6})\b/u',
        'price' => '/\b(pret\w*|cost\w*|cat (ma )?costa|cat e(ste)?\b|tarif\w*|lei\b|ron\b|montaj\w*|transport\w*|price\w*|how much|installation|delivery fee|fitting|ar\b|arak?\b|mennyibe|koltseg\w*|beszereles\w*|szallitas\w*)/u',
        'promise' => '/\b(stoc\w*|disponibil\w*|termen\w*|livr\w*|cand ajung\w*|garant\w*|reducer\w*|discount\w*|oferta speciala|promoti\w*|deplas\w*|veniti (la|in)|ajungeti (la|in)|acoperi\w*|compatibil\w*|se potriv\w*|stock|available|availability|lead time|warranty|guarantee|do you (come|travel|deliver)|coverage|compatible|keszlet\w*|raktar\w*|hatarido\w*|garanci\w*|kedvezmeny\w*|akcio\w*|kiszall\w*|kompatibil\w*)/u',
        'contact' => '/\b(adres\w*|unde (sunteti|va gasesc|e showroom)|showroom\w*|program\w*|orar\w*|deschis\w*|telefon\w*|e-?mail|contact\w*|address|where are you|opening hours|open\b|phone|cim\w*|hol (van|talal)|nyitvatartas\w*|nyitva|bemutatoterem\w*)/u',
        'measure' => '/\b(masur\w*|grosime\w*|perete\w*|pereti\w*|toc\w*|gol(ul)? de zidarie|dimensiun\w*|measur\w*|wall thickness|thickness|frame\b|dimensions?|felmer\w*|falvastag\w*|meret\w*|tok\b)/u',
        'greeting' => '/^(buna( ziua| seara| dimineata)?|salut\w*|hello|hi|hey|good (morning|afternoon|evening)|szia|jo napot|udv\w*|hali)[ !.,]*$/u',
    ];

    public function __construct(private KnowledgeBase $kb, private ?AnswerProvider $provider = null) {}

    public static function enabled(): bool
    {
        return (bool) config('edoors.assistant.enabled') && (bool) Settings::get('assistant_enabled', true);
    }

    public function session(?string $uuid, string $locale): ChatSession
    {
        $s = $uuid && Str::isUuid($uuid) ? ChatSession::where('uuid', $uuid)->first() : null;

        return $s ?? ChatSession::create(['uuid' => (string) Str::uuid(), 'locale' => $locale, 'state' => []]);
    }

    /** @return array{text:string,sources:array,actions:array,mode:string,summary:?array,message_id:?int} */
    public function reply(ChatSession $session, string $input, string $locale): array
    {
        $input = Text::squash(mb_substr(strip_tags($input), 0, (int) config('edoors.assistant.max_input_chars')));
        $t = fn (string $k, array $r = []) => __('assistant.'.$k, $r, $locale);
        $contact = Settings::contact();
        $phone = ['phone' => $contact['phone_display'], 'email' => $contact['email']];

        if (! self::enabled()) {
            return $this->out($session, null, $t('off', $phone), 'fallback', $locale);
        }
        if ($session->message_count >= (int) config('edoors.assistant.session_message_limit') || ! $this->withinDailyLimit()) {
            return $this->out($session, null, $t('limit', $phone), 'fallback', $locale, actions: ['transfer']);
        }
        if ($input === '') {
            return $this->out($session, null, $t('empty'), 'fallback', $locale);
        }
        // Datele de contact scrise în conversație nu se păstrează: se cer doar în formularul de transfer, cu acord.
        $safe = Text::redact($input);
        $n = Text::normalize($input);
        $is = fn (string $intent) => (bool) preg_match(self::INTENTS[$intent], $n);
        $state = $this->collect($session->state ?? [], $input, $n);
        $session->forceFill(['state' => $state, 'locale' => $locale])->save();
        $this->store($session, 'user', $safe);

        if ($is('injection')) {
            return $this->out($session, $safe, $t('refuse_rules'), 'refuz', $locale);
        }
        if ($is('private')) {
            return $this->out($session, $safe, $t('refuse_private', $phone), 'refuz', $locale);
        }
        if (preg_match(self::INTENTS['estimate'], $n, $m)) {
            return $this->estimate($session, $safe, sprintf('EST-%s-%06d', $m[1], (int) $m[2]), $locale);
        }
        if ($is('greeting')) {
            return $this->out($session, $safe, $t('greeting', ['name' => $this->name()]), 'kb', $locale);
        }
        if ($is('human')) {
            return $this->out($session, $safe, $t('human'), 'kb', $locale, actions: ['transfer']);
        }
        if ($is('price')) {
            return $this->price($session, $safe, $state, $locale, $is('promise'));
        }
        if ($is('measure') || (! empty($state['unknown']) && ! empty($state['quantity']))) {
            $text = $t('measure');
            if (! empty($state['quantity'])) {
                $text .= "\n\n".trans_choice('assistant.kept_quantity', $state['quantity'], ['count' => $state['quantity']], $locale);
            }
            if (! empty($state['location'])) {
                $text .= ' '.$t('travel_unconfirmed', ['place' => $state['location']]);
            }
            $text .= "\n\n".$t('ask_type')."\n\n".$t('offer_summary');

            return $this->out($session, $safe, $text, 'kb', $locale, $this->searchSources($input, $locale, 2), ['transfer']);
        }
        if ($is('contact')) {
            $text = $t('contact', ['address' => $contact['showroom_address']] + $phone);
            $text .= ! empty($contact['opening_hours_text']) ? "\n".$t('hours', ['hours' => $contact['opening_hours_text']]) : "\n".$t('hours_unconfirmed');

            return $this->out($session, $safe, $text, 'kb', $locale, [['title' => __('site.nav_contact', [], $locale), 'url' => Urls::path('contact', $locale)]]);
        }

        $hits = $this->kb->search($input, $locale);
        $strong = array_values(array_filter($hits, fn ($h) => $h['score'] >= 1.2));
        if ($is('promise')) {
            // Subiecte care cer surse actuale aprobate: fără dovezi clare nu se promite nimic.
            $text = $strong ? $t('promise_with_source')."\n\n".$this->excerpt($strong[0]['text'], $input) : $t('promise_no_source');
            if (! empty($state['location'])) {
                $text .= "\n\n".$t('travel_unconfirmed', ['place' => $state['location']]);
            }

            return $this->out($session, $safe, $text."\n\n".$t('confirm_with_consultant'), $strong ? 'kb' : 'fallback', $locale, $this->sources($strong), ['transfer'], ! $strong);
        }
        if ($strong) {
            $text = $this->provider?->answer($safe, array_slice($strong, 0, 3), $locale, $this->name());
            $mode = $text ? 'furnizor' : 'kb';
            $text ??= $t('from_site')."\n\n".$this->excerpt($strong[0]['text'], $input);
            $actions = ! empty($state['quantity']) ? ['transfer'] : [];

            return $this->out($session, $safe, $text, $mode, $locale, $this->sources($strong), $actions);
        }

        return $this->out($session, $safe, $t('unknown', $phone), 'fallback', $locale, $this->sources($hits), ['transfer'], true);
    }

    /** Rezumatul exact care ar ajunge la echipă; se arată vizitatorului înainte de confirmare. */
    public function summary(ChatSession $session, string $locale): array
    {
        $s = $session->state ?? [];
        $t = fn (string $k) => __('assistant.sum.'.$k, [], $locale);
        $rows = [];
        if (! empty($s['quantity'])) {
            $rows[$t('quantity')] = (string) $s['quantity'];
        }
        if (! empty($s['location'])) {
            $rows[$t('location')] = $s['location'];
        }
        if (! empty($s['unknown'])) {
            $rows[$t('unknown')] = $t('unknown_value');
        }
        $topics = array_slice($s['topics'] ?? [], -3);
        if ($topics) {
            $rows[$t('topics')] = implode(' · ', $topics);
        }

        return $rows;
    }

    private function price(ChatSession $session, string $safe, array $state, string $locale, bool $alsoPromise): array
    {
        $t = fn (string $k, array $r = []) => __('assistant.'.$k, $r, $locale);
        $link = [['title' => __('config.title', [], $locale), 'url' => Urls::path('configurator', $locale)]];
        if (empty($state['quantity'])) {
            return $this->out($session, $safe, $t('price_ask_quantity'), 'calculator', $locale, $link);
        }
        try {
            $prev = app()->getLocale();
            app()->setLocale($locale);
            $q = app(PriceCalculator::class)->quote(['lines' => [['type' => PriceCalculator::UNKNOWN, 'quantity' => $state['quantity']]], 'montaj' => true, 'transport' => true]);
            app()->setLocale($prev);
        } catch (\Throwable) {
            app()->setLocale($prev ?? $locale);

            return $this->out($session, $safe, $t('price_unavailable'), 'fallback', $locale, $link, ['transfer'], true);
        }
        $lines = [];
        foreach ($q['lines'] as $l) {
            if ($l['code'] !== 'usa') {
                $lines[] = '• '.$l['label'].': '.(! empty($l['free']) ? __('config.free', [], $locale) : Money::format($l['total_bani']));
            }
        }
        $text = trans_choice('assistant.price_services', $state['quantity'], ['count' => $state['quantity']], $locale)."\n".implode("\n", $lines)
            ."\n".$t('price_services_total', ['total' => Money::format($q['services_bani'])])
            ."\n\n".$t('price_doors_on_request')."\n".$t('price_conflict');
        if ($alsoPromise) {
            $text .= "\n".$t('confirm_with_consultant');
        }
        if (! empty($state['location'])) {
            $text .= "\n".$t('travel_unconfirmed', ['place' => $state['location']]);
        }

        return $this->out($session, $safe, $text, 'calculator', $locale, $link, ['transfer']);
    }

    private function estimate(ChatSession $session, string $safe, string $number, string $locale): array
    {
        $t = fn (string $k, array $r = []) => __('assistant.'.$k, $r, $locale);
        $link = [['title' => __('config.title', [], $locale), 'url' => Urls::path('configurator', $locale)]];
        $e = Estimate::where('number', $number)->first();
        // Conținutul estimării nu se dezvăluie în chat (numărul nu dovedește cine întreabă); se comunică doar valabilitatea.
        if (! $e) {
            return $this->out($session, $safe, $t('estimate_unknown', ['number' => $number]), 'fallback', $locale, $link, ['transfer']);
        }
        $key = app(EstimateService::class)->isExpired($e) ? 'estimate_expired' : 'estimate_valid';

        return $this->out($session, $safe, $t($key, ['number' => $number, 'date' => $e->valid_until?->format('d.m.Y')]), 'kb', $locale, $link, ['transfer']);
    }

    private function collect(array $state, string $raw, string $n): array
    {
        if (preg_match('/\b(\d{1,3}|'.implode('|', array_keys(self::NUMBERS)).')\s+(de\s+)?(usi|usa|usile|doors?|ajto\w*)\b/u', $n, $m)) {
            $q = is_numeric($m[1]) ? (int) $m[1] : self::NUMBERS[$m[1]];
            if ($q >= 1 && $q <= 200) {
                $state['quantity'] = $q;
            }
        }
        if (preg_match('/\b(?:în|in|din|la|from|near)\s+(\p{Lu}[\p{L}\-]+(?:\s+\p{Lu}[\p{L}\-]+)?)/u', $raw, $m)
            || preg_match('/\b(\p{Lu}[\p{L}\-]+?)(?:ban|ben|on|en|ön|ról|ről|ból|ből)\b/u', $raw, $m)) {
            $state['location'] = mb_substr($m[1], 0, 60);
        }
        if (preg_match('/\b(nu stiu|nu cunosc|habar n-?am|not sure|don\'?t know|nem tudom)\b/u', $n)) {
            $state['unknown'] = true;
        }
        foreach (['measure' => 'măsurători', 'price' => 'preț', 'promise' => 'disponibilitate/termene'] as $intent => $label) {
            if (preg_match(self::INTENTS[$intent], $n) && ! in_array($label, $state['topics'] ?? [], true)) {
                $state['topics'][] = $label;
            }
        }

        return $state;
    }

    private function searchSources(string $q, string $locale, int $limit): array
    {
        return $this->sources(array_slice($this->kb->search($q, $locale), 0, $limit));
    }

    private function sources(array $hits): array
    {
        return array_values(array_map(fn ($h) => ['title' => $h['title'], 'url' => $h['url']], array_filter($hits, fn ($h) => ! empty($h['url']))));
    }

    /** Cele mai relevante propoziții din fragment (fără reformulare: nu se pot inventa afirmații). */
    private function excerpt(string $text, string $query): string
    {
        $terms = array_map([KnowledgeBase::class, 'stem'], array_filter(Text::terms($query), fn ($x) => mb_strlen($x) > 3));
        $sentences = preg_split('/(?<=[.!?])\s+|\n+/u', $text) ?: [$text];
        $scored = [];
        foreach ($sentences as $i => $s) {
            $norm = Text::normalize($s);
            $scored[$i] = count(array_filter($terms, fn ($x) => str_contains($norm, $x)));
        }
        arsort($scored);
        $keep = array_slice(array_keys(array_filter($scored)), 0, 3) ?: [0, 1];
        sort($keep);

        return mb_substr(trim(implode(' ', array_map(fn ($i) => trim($sentences[$i] ?? ''), $keep))), 0, 600);
    }

    private function out(ChatSession $session, ?string $question, string $text, string $mode, string $locale, array $sources = [], array $actions = [], bool $unanswered = false): array
    {
        if ($unanswered && $question) {
            $hash = hash('sha256', $locale.'|'.Text::normalize($question));
            $u = UnansweredQuestion::firstOrCreate(['question_hash' => $hash], ['locale' => $locale, 'question' => $question]);
            if (! $u->wasRecentlyCreated) {
                $u->increment('count');
            }
        }
        $msg = $session->exists ? $this->store($session, 'assistant', $text, $sources, $mode) : null;
        if ($session->exists) {
            $session->increment('message_count');
        }
        $summary = in_array('transfer', $actions, true) ? $this->summary($session, $locale) : null;

        return ['text' => $text, 'sources' => $sources, 'actions' => $actions, 'mode' => $mode, 'summary' => $summary, 'message_id' => $msg?->id];
    }

    private function store(ChatSession $s, string $role, string $text, array $sources = [], ?string $mode = null): ChatMessage
    {
        return ChatMessage::create(['chat_session_id' => $s->id, 'role' => $role, 'text' => $text, 'sources' => $sources ?: null, 'mode' => $mode, 'created_at' => now()]);
    }

    private function withinDailyLimit(): bool
    {
        $key = 'edors.zi.'.now()->toDateString();
        Cache::add($key, 0, now()->endOfDay());

        return Cache::increment($key) <= (int) config('edoors.assistant.daily_message_limit');
    }

    private function name(): string
    {
        return (string) Settings::get('assistant_name', config('edoors.brand.assistant_name'));
    }
}
