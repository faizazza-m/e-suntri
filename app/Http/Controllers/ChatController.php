<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function fetchMessages($user_id)
    {
        if (! $this->canContact(Auth::id(), \App\Models\User::findOrFail($user_id)) &&
            ! $this->canContact($user_id, \App\Models\User::find(Auth::id()))) {
            abort(403, 'Anda tidak memiliki akses untuk melihat pesan ini.');
        }

        $messages = \App\Models\Message::where(function($q) use ($user_id) {
                $q->where('sender_id', Auth::id())
                  ->where('receiver_id', $user_id);
            })->orWhere(function($q) use ($user_id) {
                $q->where('sender_id', $user_id)
                  ->where('receiver_id', Auth::id());
            })
            ->orderBy('created_at', 'asc')
            ->get();
            
        // Mark as read
        \App\Models\Message::where('sender_id', $user_id)
            ->where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json($messages);
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'content' => 'required|string|max:1000'
        ]);

        $receiver = \App\Models\User::findOrFail($request->receiver_id);

        // Penerima harus orang yang memang terhubung dengan pengirim.
        // Tanpa cek ini, user bisa mengirim pesan ke user id mana saja
        // hanya dengan menebak receiver_id.
        if (! $this->canContact(Auth::id(), $receiver)) {
            abort(403, 'Anda tidak dapat mengirim pesan ke pengguna ini.');
        }

        $message = \App\Models\Message::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $receiver->id,
            'content' => $request->content,
            'is_read' => false,
        ]);

        broadcast(new \App\Events\MessageSent($message))->toOthers();

        return response()->json($message);
    }

    /**
     * Menentukan apakah $fromUserId boleh mengirim pesan ke $receiver.
     *
     * Aturannya:
     *  - Admin boleh menghubungi siapa saja.
     *  - Wali hanya boleh menghubungi musyrif halaqoh / wali kelas anaknya,
     *    atau admin.
     *  - Selain itu hanya boleh menghubungi diri sendiri (dicegah di atas).
     */
    private function canContact($fromUserId, $receiver)
    {
        $fromUser = \App\Models\User::find($fromUserId);
        if (!$fromUser) return false;

        if ((int) $fromUserId === (int) $receiver->id) {
            return false;
        }

        // Admin & Mudir & Bendahara: bebas menghubungi user lain.
        if (in_array((int) $fromUser->role_id, [1, 6, 7], true)) {
            return true;
        }

        // Wali: hanya ke admin, musyrif halaqoh, atau wali kelas anaknya.
        if ((int) $fromUser->role_id === 3) {
            $wali = \App\Models\WaliSantri::where('user_id', $fromUserId)->first();
            if (! $wali) {
                return false;
            }

            if ((int) $receiver->role_id === 1) {
                return true;
            }

            $santri = \App\Models\Santri::with(['halaqoh', 'kelas'])->find($wali->santri_id);
            if (! $santri) {
                return false;
            }

            $musyrifId = $santri->halaqoh->musyrif_id ?? null;
            $waliKelasId = $santri->kelas->wali_kelas_id ?? null;

            $allowedIds = [];
            foreach ([$musyrifId, $waliKelasId] as $id) {
                if (! $id) {
                    continue;
                }
                $allowedIds[] = (int) $id;
            }

            return in_array((int) $receiver->id, $allowedIds, true);
        }

        // Musyrif (2) & Guru (5) logic: Bisa menghubungi Wali Santri dari santri yang mereka bina
        if (in_array((int) $fromUser->role_id, [2, 5], true)) {
             if ((int) $receiver->role_id === 1) return true; // Bisa ke admin

             if ((int) $receiver->role_id === 3) {
                 // Cek apakah receiver adalah wali dari santri yang diampu musyrif/guru ini
                 return \App\Models\WaliSantri::whereHas('santri', function($q) use ($fromUserId) {
                     $q->whereHas('halaqoh', function($q2) use ($fromUserId) {
                         $q2->where('musyrif_id', $fromUserId);
                     });
                 })->where('user_id', $receiver->id)->exists();
             }
        }

        return false;
    }
}
