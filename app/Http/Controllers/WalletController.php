<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WalletController extends Controller
{
    public function index()
    {
        return response()->json([
            'solde' => Auth::user()->solde
        ]);
    }

    public function spend(Request $request)
    {
        $validated = $request->validate([
            'montant' => 'required|integer|min:10',
        ]);

        $user = Auth::user();
        $montant = $validated['montant'];

        if ($user->solde < $montant) {
            return response()->json([
                'message' => 'Solde insuffisant'
            ], 422);
        }

        $user->solde -= $montant;
        $user->save();

        return response()->json([
            'message' => 'Dépense réussie',
            'solde' => $user->solde
        ]);
    }
}
