<?php

namespace App\Jobs;

use App\Models\Message;
use App\Models\Student;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Menyusun pesan untuk orang tua, mencatatnya di riwayat, lalu mengirimnya. */
class NotifyParent implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $studentId, public string $message, public string $type = 'pengumuman') {}

    public function handle(): void
    {
        $student = Student::with('schoolClass')->find($this->studentId);
        if (! $student) {
            return;
        }

        $record = Message::create([
            'student_id' => $student->id,
            'phone'      => $student->parent_phone,
            'type'       => $this->type,
            'body'       => config('app.name').": Ananda {$student->name} (kelas {$student->schoolClass->name}) {$this->message}. Tanggal ".now()->format('d-m-Y').'.',
        ]);

        SendWhatsApp::dispatch($record->id);
    }
}
