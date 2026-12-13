<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsApp;
use App\Models\Message;
use App\Models\Student;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->toString();

        return view('admin.messages.index', [
            'status'   => $status,
            'messages' => Message::with('student')->when($status, fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function resend(Message $message)
    {
        abort_if($message->status === 'terkirim', 422);

        // Nomor terbaru dipakai, siapa tahu sebelumnya salah atau kosong
        $message->update(['status' => 'antre', 'error' => null, 'phone' => $message->student?->parent_phone ?? $message->phone]);
        SendWhatsApp::dispatch($message->id);

        return back()->with('success', 'Pesan diantrekan ulang.');
    }

    /** Pengumuman ke semua orang tua siswa aktif; satu pesan per nomor. */
    public function announce(Request $request)
    {
        $text = $request->validate(['body' => ['required', 'string', 'max:1000']])['body'];

        $phones = Student::where('is_active', true)->whereNotNull('parent_phone')->where('parent_phone', '!=', '')
            ->distinct()->pluck('parent_phone');

        foreach ($phones as $phone) {
            $message = Message::create(['phone' => $phone, 'type' => 'pengumuman', 'body' => config('app.name').": $text"]);
            SendWhatsApp::dispatch($message->id);
        }

        return back()->with('success', "Pengumuman diantrekan ke {$phones->count()} nomor.");
    }
}
