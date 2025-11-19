<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\Question;
use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PollController extends Controller
{
    /**
     * Tampilkan daftar semua polling.
     */
    public function index()
    {
        $polls = Poll::latest()->paginate(10);
        return view('polls.index', compact('polls'));
    }

    /**
     * Tampilkan form untuk membuat polling baru.
     */
    public function create()
    {
        return view('polls.create');
    }

    /**
     * Simpan polling baru ke database.
     */
    public function store(Request $request)
    {
        // 1. Bersihkan data input dari pertanyaan atau jawaban yang kosong. 
        // Ini adalah KUNCI untuk mengatasi error "Jawaban harus diisi"
        $questions = collect($request->input('questions'))->filter(function ($question) {
            // Hapus pertanyaan jika teksnya kosong
            if (empty($question['text'])) {
                return false;
            }
            
            // Filter jawaban yang teksnya kosong dari pertanyaan ini
            $question['answers'] = collect($question['answers'])->filter(fn($a) => !empty($a['text']))->toArray();
            
            return true;
        })->values(); // Reset kunci array

        // Ganti data 'questions' di request dengan data yang sudah dibersihkan
        $request->merge(['questions' => $questions->toArray()]);


        // 2. Validasi data
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'questions' => 'required|array|min:1', 
            'questions.*.text' => 'required|string|max:255',
            'questions.*.answers' => 'required|array|min:2', 
            'questions.*.answers.*.text' => 'required|string|max:255',
        ]);


        // 3. Simpan Polling dan Relasinya
        DB::transaction(function () use ($validated) {
            $poll = Poll::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
                'user_id' => Auth::id(), 
            ]);

            foreach ($validated['questions'] as $qData) {
                // Simpan Pertanyaan
                $question = $poll->questions()->create(['text' => $qData['text']]);
                
                // Siapkan array model Answer untuk disisipkan
                $answersToInsert = array_map(function($aData) {
                    return new Answer(['text' => $aData['text']]);
                }, $qData['answers']);

                // Simpan semua Jawaban sekaligus
                $question->answers()->saveMany($answersToInsert);
            }
        });

        return redirect()->route('polls.index')->with('success', 'Polling baru berhasil dibuat!');
    }

    /**
     * Tampilkan polling tertentu.
     */
    public function show(Poll $poll)
    {
        $poll->load('questions.answers');
        return view('polls.show', compact('poll'));
    }

    /**
     * Tampilkan form untuk mengedit polling.
     */
    public function edit(Poll $poll)
    {
        // Memastikan relasi dimuat untuk mengisi form dinamis
        $poll->load('questions.answers');
        return view('polls.edit', compact('poll'));
    }

    /**
     * Update polling di database.
     */
    public function update(Request $request, Poll $poll)
    {
        // 1. Bersihkan data input dari pertanyaan atau jawaban yang kosong
        $questions = collect($request->input('questions'))->filter(function ($question) {
            if (empty($question['text'])) {
                return false;
            }
            // Filter jawaban yang kosong
            $question['answers'] = collect($question['answers'])->filter(fn($a) => !empty($a['text']))->toArray();
            return true;
        })->values();

        $request->merge(['questions' => $questions->toArray()]);

        // 2. Validasi data (Memasukkan validasi untuk ID lama)
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'questions' => 'required|array|min:1',
            'questions.*.id' => 'nullable|integer|exists:questions,id', // ID Pertanyaan lama (dari hidden input)
            'questions.*.text' => 'required|string|max:255',
            'questions.*.answers' => 'required|array|min:2',
            'questions.*.answers.*.id' => 'nullable|integer|exists:answers,id', // ID Jawaban lama (dari hidden input)
            'questions.*.answers.*.text' => 'required|string|max:255',
        ]);


        // 3. Update Polling dan Sinkronisasi Relasinya (CRUD anak-anak)
        DB::transaction(function () use ($poll, $validated) {
            // Update data utama Poll
            $poll->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
            ]);

            $existingQuestionIds = $poll->questions->pluck('id')->toArray();
            $updatedQuestionIds = [];

            foreach ($validated['questions'] as $qData) {
                // A. Update atau Create Pertanyaan
                if (isset($qData['id'])) {
                    // Update Pertanyaan yang sudah ada
                    $question = Question::find($qData['id']);
                    $question->update(['text' => $qData['text']]);
                    $updatedQuestionIds[] = $question->id;
                } else {
                    // Buat Pertanyaan baru
                    $question = $poll->questions()->create(['text' => $qData['text']]);
                }
                
                $existingAnswerIds = $question->answers->pluck('id')->toArray();
                $updatedAnswerIds = [];

                foreach ($qData['answers'] as $aData) {
                    // B. Update atau Create Jawaban
                    if (isset($aData['id'])) {
                        // Update Jawaban yang sudah ada
                        $answer = Answer::find($aData['id']);
                        $answer->update(['text' => $aData['text']]);
                        $updatedAnswerIds[] = $answer->id;
                    } else {
                        // Buat Jawaban baru
                        $question->answers()->create(['text' => $aData['text']]);
                    }
                }
                
                // C. Hapus Jawaban lama yang tidak ada di input form
                $answersToDelete = array_diff($existingAnswerIds, $updatedAnswerIds);
                Answer::destroy($answersToDelete);
            }

            // D. Hapus Pertanyaan lama yang tidak ada di input form
            $questionsToDelete = array_diff($existingQuestionIds, $updatedQuestionIds);
            Question::destroy($questionsToDelete);
        });

        return redirect()->route('polls.index')->with('success', 'Polling berhasil diperbarui!');
    }

    /**
     * Hapus polling dari database.
     */
    public function destroy(Poll $poll)
    {
        $poll->delete();
        return redirect()->route('polls.index')->with('success', 'Polling berhasil dihapus.');
    }
}