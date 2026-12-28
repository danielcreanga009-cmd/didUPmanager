<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Client\ConnectionException;

class AuthController extends Controller
{
    public function login(){
        return view('login');
    }

    public function checkAccount(Request $request){
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'password' => 'required|string',
            'codScuola' => 'required|string|max:255',
        ]);

        $credenziali = [
            'name' => $validated['name'],
            'password' => $validated['password'],
            'codScuola' => $validated['codScuola'],
        ];

        
        try {
            $response = Http::timeout(60)->post('http://127.0.0.1:3000/verify-argo', $credenziali);
        } catch (ConnectionException $e) {
            return back()->with('error', 'Servizio Argo non raggiungibile.');
        }

        if ($response->status() === 401 && $response->json('valid') === false) {
            return back()->with('error', 'Credenziali non valide');
        }
        if (! $response->successful() || $response->json('valid') !== true || ! is_string($response->json('idUtenteArgo')) || $response->json('idUtenteArgo') === '') {
            return back()->with('error', 'Verifica Argo non riuscita.');
        }

        $idArgo = $response->json('idUtenteArgo');


        if ($response->json('valid')) {
            //crea utente se primo accesso e fare il login
            $user = User::where('name', $credenziali['name'])
            ->where('idArgo', $idArgo)
            ->first();

            if($user){
                Auth::login($user);
            } else{
                $user = User::create([
                    'name' => $credenziali['name'],
                    'password' => $credenziali['password'],
                    'idArgo' => $idArgo,
                ]);
                Auth::login($user);
            }

            $request->session()->regenerate();
            try {
                $sync = $this->sincronizza($credenziali, $user->id);
            } catch (ConnectionException $e) {
                $sync = null;
            }
            if (! $sync || ! $sync->successful() || $sync->json('success') !== true) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('error', 'Sincronizzazione non riuscita.');
            }
            return redirect()->route('welcome');
        } else{
            return redirect()->back()->with('error', 'Credenziali non valide');
        }

    }

    private function sincronizza(array $credenziali, int $userId){
        return Http::timeout(120)->post('http://127.0.0.1:3000/sinc', [
            ...$credenziali,
            'user_id' => $userId,
        ]);
    }

    public function logout(Request $request){
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }

}
