<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * 🧾 List all users (Admin only)
     */
    public function index()
    {
        $users = User::latest()->get();

        return response()->json([
            'message' => 'Users fetched successfully',
            'users' => $users
        ]);
    }

    /**
     * 👑 Promote user to vendor (Admin only)
     */
    public function makeVendor($id)
    {
        $user = User::findOrFail($id);

        // Prevent duplicate promotion
        if ($user->role === 'vendor') {
            return response()->json([
                'message' => 'User is already a vendor'
            ], 400);
        }

        // Update role
        $user->role = 'vendor';
        $user->save();

        // Create or restore vendor profile (e.g. after a prior rejection)
        Vendor::updateOrCreate(
            ['user_id' => $user->id],
            ['status' => Vendor::STATUS_APPROVED]
        );

        return response()->json([
            'message' => 'User promoted to vendor successfully',
            'user' => $user->load('vendor') // include vendor relation
        ]);
    }
}