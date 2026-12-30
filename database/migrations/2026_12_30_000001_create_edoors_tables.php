<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 120)->primary();
            $t->json('value')->nullable();
            $t->timestamps();
        });

        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->string('path');                       // cale relativă pe discul public «media»
            $t->string('original_name')->nullable();
            $t->char('sha256', 64)->unique();
            $t->string('mime', 80);
            $t->unsignedBigInteger('bytes');
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->json('alt')->nullable();              // {ro,hu,en}
            $t->string('caption')->nullable();
            $t->unsignedTinyInteger('focal_x')->default(50);
            $t->unsignedTinyInteger('focal_y')->default(50);
            $t->json('variants')->nullable();         // {"480":"path","960":...}
            $t->string('source_url', 600)->nullable();
            $t->unsignedBigInteger('source_id')->nullable()->index();
            $t->string('kind', 20)->default('image'); // image|document
            $t->timestamps();
        });

        Schema::create('collections', function (Blueprint $t) {
            $t->id();
            $t->string('path')->unique();             // ex. «usi-interior-edoors»
            $t->foreignId('parent_id')->nullable()->constrained('collections')->nullOnDelete();
            $t->string('kind', 40)->default('usi-interior');
            $t->json('name');
            $t->json('intro')->nullable();
            $t->json('blocks')->nullable();           // blocuri suplimentare importate (documente, galerii)
            $t->text('usage_note')->nullable();       // utilizări documentate (ex. apartament, nu exterior)
            $t->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $t->integer('sort')->default(0);
            $t->string('status', 20)->default('published');
            $t->json('seo')->nullable();
            $t->json('translation_status')->nullable();
            $t->unsignedBigInteger('source_id')->nullable()->index();
            $t->char('source_hash', 64)->nullable();
            $t->timestamp('source_modified_at')->nullable();
            $t->timestamp('locally_edited_at')->nullable();
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('collection_id')->nullable()->constrained()->nullOnDelete();
            $t->string('path')->unique();             // calea completă veche, fără slash inițial/final
            $t->json('name');
            $t->json('subtitle')->nullable();
            $t->string('family', 120)->nullable()->index();
            $t->string('finish', 120)->nullable()->index();
            $t->string('type', 60)->default('usa-interior')->index();
            $t->boolean('has_glass')->nullable();
            $t->json('description')->nullable();      // HTML sanitizat pe limbă
            $t->json('specs')->nullable();            // [{label,value,unit}]
            $t->unsignedBigInteger('price_bani')->nullable(); // null => «Solicită preț»
            $t->boolean('configurable')->default(false);
            $t->foreignId('main_media_id')->nullable()->constrained('media')->nullOnDelete();
            $t->string('status', 20)->default('published')->index();
            $t->integer('sort')->default(0);
            $t->text('search_text')->nullable();      // text normalizat fără diacritice
            $t->json('seo')->nullable();
            $t->json('translation_status')->nullable();
            $t->unsignedBigInteger('source_id')->nullable()->index();
            $t->char('source_hash', 64)->nullable();
            $t->timestamp('source_modified_at')->nullable();
            $t->timestamp('locally_edited_at')->nullable();
            $t->timestamps();
        });

        Schema::create('product_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $t->string('role', 20)->default('gallery'); // gallery|finish|detail
            $t->string('label')->nullable();
            $t->integer('sort')->default(0);
            $t->unique(['product_id', 'media_id', 'role']);
        });

        Schema::create('product_accessory', function (Blueprint $t) {
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('accessory_id')->constrained('products')->cascadeOnDelete();
            $t->primary(['product_id', 'accessory_id']);
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('path')->unique();             // «» pentru prima pagină
            $t->string('template', 40)->default('standard');
            $t->json('title');
            $t->json('blocks')->nullable();           // {ro:[...],hu:[...],en:[...]}
            $t->string('status', 20)->default('published');
            $t->boolean('legal_review')->default(false);
            $t->json('seo')->nullable();
            $t->json('translation_status')->nullable();
            $t->unsignedBigInteger('source_id')->nullable()->index();
            $t->char('source_hash', 64)->nullable();
            $t->timestamp('source_modified_at')->nullable();
            $t->timestamp('locally_edited_at')->nullable();
            $t->timestamps();
        });

        Schema::create('content_revisions', function (Blueprint $t) {
            $t->id();
            $t->morphs('subject');
            $t->json('data');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reason')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('import_runs', function (Blueprint $t) {
            $t->id();
            $t->string('command', 80);
            $t->boolean('dry_run')->default(false);
            $t->json('stats')->nullable();
            $t->json('errors')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
        });

        Schema::create('import_items', function (Blueprint $t) {
            $t->id();
            $t->string('source_type', 40);
            $t->string('source_key', 191);
            $t->nullableMorphs('target');
            $t->char('source_hash', 64)->nullable();
            $t->string('last_action', 30)->nullable();
            $t->foreignId('import_run_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['source_type', 'source_key']);
        });

        Schema::create('url_entries', function (Blueprint $t) {
            $t->id();
            $t->string('path', 400);                  // fără slash la capete; «» = rădăcină
            $t->string('locale', 5)->default('ro');
            $t->string('type', 30)->default('pagina');
            $t->nullableMorphs('subject');
            $t->string('old_url', 600)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('zone', 60)->nullable();
            $t->string('title', 300)->nullable();
            $t->string('description', 500)->nullable();
            $t->string('canonical', 600)->nullable();
            $t->boolean('indexable')->default(true);
            $t->boolean('in_sitemap')->default(true);
            $t->string('action', 30)->default('pastrat'); // pastrat|redirect|retras|nou|exceptie
            $t->string('redirect_to', 600)->nullable();
            $t->string('reason', 300)->nullable();
            $t->unsignedSmallInteger('old_status')->nullable();
            $t->unsignedSmallInteger('last_status')->nullable();
            $t->string('test_result', 120)->nullable();
            $t->unsignedInteger('inbound_links')->default(0);
            $t->json('errors')->nullable();
            $t->json('google')->nullable();           // date importate manual/API, cu data verificării
            $t->timestamp('lastmod')->nullable();
            $t->timestamp('checked_at')->nullable();
            $t->timestamps();
            $t->unique(['path', 'locale']);
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path', 400)->unique();
            $t->string('to_path', 600);
            $t->unsignedSmallInteger('code')->default(301);
            $t->boolean('active')->default(true);
            $t->unsignedBigInteger('hits')->default(0);
            $t->string('reason')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('tariff_versions', function (Blueprint $t) {
            $t->id();
            $t->string('version', 40)->unique();
            $t->string('currency', 3)->default('RON');
            $t->json('rules');
            $t->string('status', 20)->default('draft'); // draft|active|archived
            $t->date('valid_from')->nullable();
            $t->date('valid_until')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('confirmed_by_owner')->default(false);
            $t->timestamps();
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('idempotency_key', 80)->unique();
            $t->string('kind', 20)->default('cerere'); // cerere|reapelare|configurator|asistent|import
            $t->string('status', 30)->default('noua')->index();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('door_count', 30)->nullable();
            $t->unsignedInteger('exact_quantity')->nullable();
            $t->string('door_style', 60)->nullable();
            $t->string('service_type', 60)->nullable();
            $t->string('location', 160)->nullable();
            $t->string('county', 60)->nullable()->index();
            $t->string('name', 160);
            $t->string('phone', 40);
            $t->string('phone_normalized', 20)->nullable()->index();
            $t->string('email', 190)->nullable();
            $t->string('contact_time', 30)->nullable();
            $t->text('message')->nullable();
            $t->string('source_title', 300)->nullable();
            $t->string('source_url', 600)->nullable();
            $t->string('origin', 40)->default('formular'); // formular|contact|configurator|asistent|produs|import-wp
            $t->string('locale', 5)->default('ro');
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->json('selection')->nullable();
            $t->boolean('consent_request')->default(false);
            $t->boolean('consent_marketing')->default(false);
            $t->string('consent_version', 40)->nullable();
            $t->string('consent_evidence', 60)->nullable(); // «formular-web» | «import: valoare gdpr=Da» | «lipsă»
            $t->json('attribution')->nullable();
            $t->char('ip_hash', 64)->nullable();
            $t->foreignId('duplicate_of')->nullable()->constrained('leads')->nullOnDelete();
            $t->timestamp('next_contact_at')->nullable();
            $t->timestamp('first_response_at')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->string('origin_system', 30)->nullable();
            $t->string('origin_id', 60)->nullable();
            $t->string('legacy_email_status')->nullable();
            $t->timestamp('anonymized_at')->nullable();
            $t->timestamps();
            $t->unique(['origin_system', 'origin_id']);
        });

        Schema::create('lead_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 30);
            $t->json('data')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('notification_outbox', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('type', 40);
            $t->string('recipient', 190);
            $t->string('subject', 300);
            $t->json('payload')->nullable();
            $t->string('status', 20)->default('pending')->index(); // pending|sent|failed|dead
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->string('last_error', 500)->nullable();
            $t->timestamp('next_attempt_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('estimates', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('number', 30)->unique();
            $t->string('locale', 5)->default('ro');
            $t->foreignId('tariff_version_id')->constrained();
            $t->string('tariff_version', 40);
            $t->string('currency', 3)->default('RON');
            $t->json('input');
            $t->json('lines');
            $t->json('assumptions')->nullable();
            $t->unsignedBigInteger('total_bani')->nullable();  // null => necesită consultant
            $t->boolean('needs_consultant')->default(false);
            $t->boolean('is_anonymous')->default(true);
            $t->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('estimates')->nullOnDelete();
            $t->unsignedSmallInteger('revision')->default(1);
            $t->string('status', 20)->default('estimare'); // estimare|oferta|trimisa|expirata
            $t->date('valid_until')->nullable();
            $t->string('pdf_path')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::table('leads', function (Blueprint $t) {
            $t->foreignId('estimate_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();
            $t->string('name');
            $t->boolean('enabled')->default(false);
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->json('content')->nullable();
            $t->text('terms')->nullable();
            $t->boolean('archived')->default(false);
            $t->boolean('terms_confirmed')->default(false);
            $t->timestamps();
        });

        Schema::create('kb_documents', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('locale', 5)->default('ro');
            $t->string('origin', 30)->default('manual');      // pagina|produs|colectie|faq|manual|document
            $t->nullableMorphs('source');
            $t->string('url', 600)->nullable();
            $t->longText('body');
            $t->string('visibility', 20)->default('public');  // public|intern
            $t->string('status', 20)->default('draft');       // draft|aprobat|retras
            $t->unsignedSmallInteger('priority')->default(50);
            $t->unsignedInteger('version')->default(1);
            $t->date('valid_from')->nullable();
            $t->date('valid_until')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->char('body_hash', 64)->nullable();
            $t->timestamp('indexed_at')->nullable();
            $t->boolean('show_in_faq')->default(false);
            $t->timestamps();
        });

        Schema::create('kb_chunks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kb_document_id')->constrained()->cascadeOnDelete();
            $t->string('locale', 5)->index();
            $t->text('text');
            $t->text('terms');                         // termeni normalizați, separați prin spațiu
            $t->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('chat_sessions', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('locale', 5)->default('ro');
            $t->json('state')->nullable();             // sloturi colectate (cantitate, localitate...) fără date de contact
            $t->unsignedSmallInteger('message_count')->default(0);
            $t->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chat_session_id')->constrained()->cascadeOnDelete();
            $t->string('role', 12);
            $t->text('text');
            $t->json('sources')->nullable();
            $t->string('mode', 20)->nullable();        // kb|calculator|fallback|furnizor|refuz
            $t->smallInteger('feedback')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('unanswered_questions', function (Blueprint $t) {
            $t->id();
            $t->string('locale', 5);
            $t->text('question');                      // anonimizată (fără telefon/e-mail)
            $t->char('question_hash', 64)->index();
            $t->unsignedInteger('count')->default(1);
            $t->string('status', 20)->default('nou');  // nou|rezolvat|ignorat
            $t->foreignId('kb_document_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 80)->index();
            $t->string('subject_type', 120)->nullable();
            $t->string('subject_id', 60)->nullable();
            $t->json('data')->nullable();
            $t->string('ip', 45)->nullable();
            $t->char('prev_hash', 64)->nullable();
            $t->char('hash', 64);
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('update_runs', function (Blueprint $t) {
            $t->id();
            $t->string('from_version', 30);
            $t->string('to_version', 30);
            $t->string('status', 30);                  // verificat|aplicat|esuat|revenit
            $t->json('log')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['update_runs', 'audit_logs', 'unanswered_questions', 'chat_messages', 'chat_sessions', 'kb_chunks', 'kb_documents',
            'campaigns', 'notification_outbox', 'lead_events'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('leads', fn (Blueprint $t) => $t->dropConstrainedForeignId('estimate_id'));
        foreach (['estimates', 'leads', 'tariff_versions', 'redirects', 'url_entries', 'import_items', 'import_runs', 'content_revisions',
            'pages', 'product_accessory', 'product_media', 'products', 'collections', 'media', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
