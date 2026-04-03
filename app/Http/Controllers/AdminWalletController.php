<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminWalletController extends Controller
{
    public function credit(Request $request, User $user)
    {
        $validated = $request->validate([
            'montant' => 'required|integer|min:1',
        ]);

        $user->solde += $validated['montant'];
        $user->save();

        return response()->json([
            'message' => 'Crédit ajouté avec succès',
            'solde' => $user->solde
        ]);
    }

    public function debit(Request $request, User $user)
    {
        $validated = $request->validate([
            'montant' => 'required|integer|min:1',
        ]);

        $montant = $validated['montant'];

        if ($user->solde < $montant) {
            return response()->json([
                'message' => 'Solde insuffisant pour ce débit'
            ], 422);
        }

        $user->solde -= $montant;
        $user->save();

        return response()->json([
            'message' => 'Débit effectué avec succès',
            'solde' => $user->solde
        ]);
    }
}
