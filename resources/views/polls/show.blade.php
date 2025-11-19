<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $poll->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <p class="mb-4">Deskripsi: {{ $poll->description ?? '-' }}</p>
                    <p class="mb-6">Status: <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $poll->status == 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ ucfirst($poll->status) }}
                        </span>
                    </p>

                    <h3 class="font-bold text-lg mb-4">Daftar Pertanyaan:</h3>

                    @foreach ($poll->questions as $question)
                        <div class="border p-4 mb-4 rounded-lg">
                            <p class="font-semibold text-md mb-2">{{ $loop->iteration }}. {{ $question->text }}</p>
                            <h4 class="text-sm font-medium ml-4 mb-2">Pilihan Jawaban:</h4>
                            <ul class="list-disc ml-8">
                                @foreach ($question->answers as $answer)
                                    <li>{{ $answer->text }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach

                    <div class="mt-6">
                        <a href="{{ route('polls.edit', $poll) }}" class="bg-blue-500 hover:bg-yellow-700 text-black font-bold py-2 px-4 rounded mr-2">
                            Edit Polling
                        </a>
                        <a href="{{ route('polls.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                            Kembali ke Daftar Polling
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>