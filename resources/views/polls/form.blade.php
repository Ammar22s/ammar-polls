@php
    $questionsData = old('questions', 
        isset($poll) 
            ? $poll->questions->map(function($q) { 
                return [
                    'id' => $q->id, // <-- ID Pertanyaan
                    'text' => $q->text, 
                    'answers' => $q->answers->map(fn($a) => [
                        'id' => $a->id, // <-- ID Jawaban
                        'text' => $a->text
                    ])->toArray()
                ]; 
            })->toArray() 
            : [['text' => '', 'answers' => [['text' => ''], ['text' => '']]]]); 
    
    $initialQuestionsJson = json_encode($questionsData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp

<form method="POST" action="{{ isset($poll) ? route('polls.update', $poll) : route('polls.store') }}">
    @csrf
    @if(isset($poll))
        @method('PUT')
    @endif

    {{-- Penanganan Error Global --}}
    @if ($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
            <strong class="font-bold">Oops! Ada kesalahan:</strong>
            <ul class="mt-2 list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    Judul & Status Polling

    <div class="mb-4">
        <label for="title" class="block font-medium text-sm text-gray-700">Judul Polling</label>
        <input id="title" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" type="text" name="title" value="{{ old('title', $poll->title ?? '') }}" required autofocus />
        @error('title') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
    </div>

    <div class="mb-4">
        <label for="description" class="block font-medium text-sm text-gray-700">Deskripsi (Opsional)</label>
        <textarea id="description" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" name="description">{{ old('description', $poll->description ?? '') }}</textarea>
        @error('description') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
    </div>

    <div class="mb-6">
        <label for="status" class="block font-medium text-sm text-gray-700">Status</label>
        <select id="status" name="status" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
            <option value="active" {{ (old('status', $poll->status ?? 'active') == 'active') ? 'selected' : '' }}>Aktif</option>
            <option value="inactive" {{ (old('status', $poll->status ?? 'active') == 'inactive') ? 'selected' : '' }}>Tidak Aktif</option>
        </select>
        @error('status') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
    </div>

    <hr class="mb-6">

    Pertanyaan dan Jawaban

    {{-- Container Form Dinamis (Menggunakan Alpine.js) --}}
    <div x-data="{ questions: {{ $initialQuestionsJson }} }">

        {{-- Loop untuk setiap Pertanyaan --}}
        <template x-for="(question, qIndex) in questions" :key="qIndex">
            <div class="question-block border border-indigo-200 p-4 mb-6 rounded-lg bg-indigo-50">
                <div class="flex justify-between items-center mb-3">
                    <label :for="'questions.' + qIndex + '.text'" class="font-bold text-md text-gray-800">
                        Pertanyaan ke- <span x-text="qIndex + 1"></span>
                    </label>
                    <button type="button" @click="questions.splice(qIndex, 1)" 
                            class="text-red-600 hover:text-red-800 text-sm py-1 px-3 bg-white rounded-md shadow">
                        Hapus Pertanyaan
                    </button>
                </div>
                
                {{-- Input Teks Pertanyaan --}}
                <input type="text" :name="'questions[' + qIndex + '][text]'" x-model="question.text" 
                       class="block mt-1 w-full border-gray-300 rounded-md shadow-sm mb-4" placeholder="Teks Pertanyaan (Cth: Apa warna kesukaanmu?)" required>
                
                {{-- HIDDEN INPUT untuk ID Pertanyaan (penting untuk UPDATE) --}}
                <input type="hidden" :name="'questions[' + qIndex + '][id]'" x-model="question.id"> 

                <h4 class="font-semibold text-sm mt-4 mb-2 ml-2 text-gray-700">Pilihan Jawaban (Minimal 2):</h4>
                
                {{-- Container Jawaban --}}
                <div class="answers-container ml-4 border-l pl-4">
                    
                    {{-- Loop untuk setiap Jawaban --}}
                    <template x-for="(answer, aIndex) in question.answers" :key="aIndex">
                        <div class="flex items-center mb-2">
                            <input type="text" :name="'questions[' + qIndex + '][answers][' + aIndex + '][text]'" x-model="answer.text" 
                                   class="block w-full border-gray-300 rounded-md shadow-sm mr-2 text-sm" placeholder="Teks Jawaban" required>
                            
                            {{-- HIDDEN INPUT untuk ID Jawaban (penting untuk UPDATE) --}}
                            <input type="hidden" :name="'questions[' + qIndex + '][answers][' + aIndex + '][id]'" x-model="answer.id">

                            {{-- Tombol Hapus Jawaban --}}
                            <button type="button" @click="question.answers.splice(aIndex, 1)" 
                                    :disabled="question.answers.length <= 2"
                                    class="text-sm px-2 py-1 bg-red-200 text-red-700 rounded disabled:opacity-50 disabled:cursor-not-allowed">
                                X
                            </button>
                        </div>
                    </template>
                    
                    {{-- Tombol Tambah Jawaban --}}
                    <button type="button" @click="question.answers.push({ text: '' })" class="text-blue-600 hover:text-blue-800 text-sm mt-2 font-medium">
                        + Tambah Jawaban
                    </button>
                </div>
            </div>
        </template>
        
        {{-- Tombol Tambah Pertanyaan --}}
        <button type="button" @click="questions.push({ text: '', answers: [{ text: '' }, { text: '' }] })" class="bg-indigo-600 hover:bg-indigo-700 text-black font-bold py-2 px-4 rounded shadow-lg mt-4">
            + Tambah Pertanyaan Baru
        </button>
    </div>

    <div class="flex items-center justify-end mt-6">
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-black font-bold py-2 px-4 rounded shadow">
            {{ isset($poll) ? 'Update Polling' : 'Simpan Polling' }}
        </button>
    </div>
</form>