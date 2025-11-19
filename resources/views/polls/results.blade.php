<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Hasil Polling: ') . $poll->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    
                    <p class="text-gray-600 mb-6">Total partisipan voting: 
                        <span class="font-bold text-lg text-indigo-600">
                            {{ $poll->votes->count() }}
                        </span> suara unik tercatat.
                    </p>

                    @foreach ($poll->questions as $question)
                        <div class="mb-8 p-4 border rounded-lg bg-gray-50">
                            <h4 class="font-bold text-xl mb-4 text-gray-800">{{ $loop->iteration }}. {{ $question->text }}</h4>
                            
                            @php
                                $totalVotesForQuestion = $question->answers->sum(fn($answer) => $answer->votes->count());
                            @endphp

                            @if ($totalVotesForQuestion == 0)
                                <p class="text-sm text-yellow-600">Belum ada suara untuk pertanyaan ini.</p>
                            @else
                                <div class="space-y-4 mt-4">
                                    @foreach ($question->answers as $answer)
                                        @php
                                            $voteCount = $answer->votes->count();
                                            $percentage = ($voteCount / $totalVotesForQuestion) * 100;
                                        @endphp
                                        
                                        <div class="results-bar">
                                            <div class="font-medium text-md">{{ $answer->text }}</div>
                                            <div class="text-sm text-gray-600 mb-1">
                                                {{ $voteCount }} suara ({{ number_format($percentage, 2) }}%)
                                            </div>
                                            
                                            <div class="w-full bg-gray-200 rounded-full h-2.5">
                                                <div class="bg-blue-600 h-2.5 rounded-full" style="width: {{ $percentage }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div class="mt-8">
                        <a href="{{ route('polls.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                            Kembali ke Daftar Polling
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>