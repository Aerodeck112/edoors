<?php

namespace App\Http\Controllers\Panou;

use App\Http\Controllers\Controller;
use App\Models\UpdateRun;
use App\Services\Update\UpdateException;
use App\Services\Update\Updater;
use App\Support\Audit;
use Illuminate\Http\Request;

class UpdateController extends Controller
{
    public function index(Updater $updater)
    {
        $notice = null;
        if ($updater->pending()) {
            try {
                $updater->finalize();
                Audit::log('actualizare.finalizata');
                $notice = ['ok', 'Actualizarea a fost finalizată: migrările bazei de date au rulat cu succes.'];
            } catch (UpdateException $e) {
                $notice = ['eroare', $e->getMessage()];
            }
        }
        $staged = session('actualizare.pachet');

        return view('panou.admin.updates', ['version' => trim((string) @file_get_contents(base_path('VERSION'))), 'runs' => UpdateRun::latest('id')->limit(15)->get(),
            'keys' => count(config('edoors.updates.trusted_keys')), 'testKey' => ! app()->environment('production'), 'notice' => $notice,
            'staged' => $staged && is_file($staged['path']) ? $staged : null, 'canRollback' => is_file(storage_path('app/actualizari/ultima.json')),
            'env' => ['php' => PHP_VERSION, 'zip' => extension_loaded('zip'), 'sodium' => function_exists('sodium_crypto_sign_verify_detached'), 'writable' => is_writable(base_path('app')) && is_writable(base_path('vendor'))]]);
    }

    /** Pasul 1: încărcare și verificare. Nimic nu se modifică încă. */
    public function verify(Request $request, Updater $updater)
    {
        $request->validate(['package' => ['required', 'file', 'max:'.(int) (config('edoors.updates.max_bytes') / 1024)]]);
        $dir = storage_path('app/actualizari/primite');
        @mkdir($dir, 0775, true);
        array_map('unlink', glob($dir.'/*.zip') ?: []);
        $path = $request->file('package')->move($dir, bin2hex(random_bytes(8)).'.zip')->getPathname();
        try {
            $m = $updater->verify($path);
        } catch (UpdateException $e) {
            @unlink($path);
            Audit::log('actualizare.respinsa', null, ['motiv' => $e->getMessage()]);

            return back()->withErrors(['package' => 'Pachet respins: '.$e->getMessage()]);
        }
        session(['actualizare.pachet' => ['path' => $path, 'version' => $m['version'], 'files' => count($m['files']), 'notes' => mb_substr((string) ($m['notes'] ?? ''), 0, 1000), 'sha256' => hash_file('sha256', $path)]]);
        Audit::log('actualizare.verificata', null, ['versiune' => $m['version']]);

        return back()->with('status', 'Pachet valid: versiunea '.$m['version'].'. Verifică detaliile și confirmă aplicarea.');
    }

    /** Pasul 2: aplicare, cu confirmare explicită. */
    public function apply(Request $request, Updater $updater)
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Bifează confirmarea înainte de aplicare.']);
        $staged = session('actualizare.pachet');
        if (! $staged || ! is_file($staged['path']) || ! hash_equals($staged['sha256'], hash_file('sha256', $staged['path']))) {
            return back()->withErrors(['package' => 'Încarcă din nou pachetul.']);
        }
        try {
            $updater->apply($staged['path'], $request->user()->id);
        } catch (UpdateException $e) {
            return back()->withErrors(['package' => $e->getMessage()]);
        } finally {
            @unlink($staged['path']);
            session()->forget('actualizare.pachet');
        }
        Audit::log('actualizare.aplicata', null, ['versiune' => $staged['version']]);

        return redirect()->route('panou.updates.index');
    }

    public function rollback(Request $request, Updater $updater)
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Bifează confirmarea înainte de revenire.']);
        try {
            $run = $updater->rollback($request->user()->id);
        } catch (UpdateException $e) {
            return back()->withErrors(['package' => $e->getMessage()]);
        }

        return redirect()->route('panou.updates.index')->with('status', 'Am revenit la versiunea '.$run->to_version.'. Datele introduse după actualizare nu se mai regăsesc în baza restaurată.');
    }
}
