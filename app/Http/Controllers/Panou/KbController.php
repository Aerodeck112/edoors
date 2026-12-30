<?php

namespace App\Http\Controllers\Panou;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\KbDocument;
use App\Models\UnansweredQuestion;
use App\Services\Assistant\KnowledgeBase;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Baza de cunoștințe a asistentului: documente cu versiune, limbă, valabilitate, prioritate și aprobare. */
class KbController extends Controller
{
    public function index(Request $request)
    {
        $q = KbDocument::withCount('chunks')->orderByDesc('priority')->orderBy('title');
        foreach (['origine' => 'origin', 'limba' => 'locale', 'stare' => 'status'] as $param => $col) {
            if ($v = $request->query($param)) {
                $q->where($col, $v);
            }
        }

        return view('panou.kb.index', ['docs' => $q->paginate(50)->withQueryString(),
            'stats' => ['feedback_plus' => ChatMessage::where('feedback', 1)->count(), 'feedback_minus' => ChatMessage::where('feedback', -1)->count(),
                'unanswered' => UnansweredQuestion::where('status', 'nou')->count(), 'provider' => config('edoors.assistant.provider')]]);
    }

    public function edit(?KbDocument $doc = null)
    {
        return view('panou.kb.form', ['doc' => $doc ?? new KbDocument(['locale' => 'ro', 'priority' => 70, 'visibility' => 'public', 'status' => 'draft', 'origin' => 'manual'])]);
    }

    public function save(Request $request, KnowledgeBase $kb, ?KbDocument $doc = null)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:250'], 'body' => ['required', 'string', 'max:60000'], 'locale' => ['required', Rule::in(['ro', 'hu', 'en'])],
            'url' => ['nullable', 'string', 'max:600'], 'visibility' => ['required', Rule::in(['public', 'intern'])], 'priority' => ['required', 'integer', 'min:1', 'max:100'],
            'valid_from' => ['nullable', 'date'], 'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'], 'show_in_faq' => ['nullable', 'boolean'],
            'origin' => ['nullable', Rule::in(['manual', 'faq', 'document'])],
        ]);
        $doc ??= new KbDocument(['origin' => $data['origin'] ?? 'manual', 'status' => 'draft']);
        $changed = ! $doc->exists || $doc->body !== $data['body'] || $doc->title !== $data['title'];
        $doc->fill(['title' => strip_tags($data['title']), 'body' => strip_tags($data['body']), 'locale' => $data['locale'], 'url' => $data['url'] ?: null,
            'visibility' => $data['visibility'], 'priority' => $data['priority'], 'valid_from' => $data['valid_from'] ?? null, 'valid_until' => $data['valid_until'] ?? null,
            'show_in_faq' => (bool) ($data['show_in_faq'] ?? false)]);
        if ($changed && $doc->exists) {
            // Un text modificat revine la ciornă până la o nouă aprobare; versiunea crește.
            $doc->version++;
            $doc->status = 'draft';
            $doc->approved_by = null;
            $doc->approved_at = null;
        }
        $doc->save();
        $kb->reindexDocument($doc);
        Audit::log('kb.salvat', $doc, ['versiune' => $doc->version]);

        return redirect()->route('panou.kb.edit', $doc)->with('status', $doc->status === 'aprobat' ? 'Document salvat.' : 'Document salvat ca ciornă. Asistentul îl folosește doar după aprobare.');
    }

    public function status(Request $request, KbDocument $doc, KnowledgeBase $kb)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['aprobat', 'retras', 'draft'])]]);
        $doc->forceFill(['status' => $data['status'], 'approved_by' => $data['status'] === 'aprobat' ? $request->user()->id : null,
            'approved_at' => $data['status'] === 'aprobat' ? now() : null])->save();
        // Retragerea elimină imediat fragmentele din index.
        $kb->reindexDocument($doc, true);
        Audit::log('kb.'.$data['status'], $doc);

        return back()->with('status', $data['status'] === 'aprobat' ? 'Document aprobat și indexat.' : 'Documentul nu mai este folosit de asistent.');
    }

    public function sync(KnowledgeBase $kb)
    {
        [$changed, $retired, $indexed] = $kb->syncContent();
        Audit::log('kb.sincronizat', null, compact('changed', 'retired', 'indexed'));

        return back()->with('status', "Sincronizat cu site-ul: $changed documente actualizate, $retired retrase, $indexed reindexate.");
    }

    public function questions()
    {
        return view('panou.kb.questions', ['questions' => UnansweredQuestion::orderByRaw("status = 'nou' desc")->orderByDesc('count')->paginate(50)]);
    }

    /** Întrebare fără răspuns → ciornă de FAQ (se publică doar după verificare și aprobare) sau ignorată. */
    public function questionUpdate(Request $request, UnansweredQuestion $question)
    {
        $data = $request->validate(['action' => ['required', Rule::in(['faq', 'ignora'])], 'answer' => ['required_if:action,faq', 'nullable', 'string', 'max:6000']]);
        if ($data['action'] === 'ignora') {
            $question->update(['status' => 'ignorat']);

            return back()->with('status', 'Întrebarea a fost marcată ca ignorată.');
        }
        $doc = KbDocument::create(['title' => mb_substr($question->question, 0, 250), 'body' => strip_tags($data['answer']), 'locale' => $question->locale,
            'origin' => 'faq', 'visibility' => 'public', 'status' => 'draft', 'priority' => 80, 'show_in_faq' => true]);
        $question->update(['status' => 'rezolvat', 'kb_document_id' => $doc->id]);
        Audit::log('kb.faq_din_intrebare', $doc);

        return redirect()->route('panou.kb.edit', $doc)->with('status', 'Am creat o ciornă de FAQ. Verifică textul și aprob-o pentru a fi folosită.');
    }
}
