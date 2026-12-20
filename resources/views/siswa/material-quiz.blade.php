@php
    $version = $item->quizVersion();
    $result = $progress->quiz_result;
    $pairs = collect($item->quiz)->where('type','PASANG')->mapWithKeys(fn ($q) => [hash('sha256',$q['parts'][1]['image']) => $q['parts'][1]])->sortKeys();
@endphp
<section id="kuis" class="lesson-card space-y-4">
    <h2 class="text-xl font-bold">Kuis materi · {{ count($item->quiz) }} soal</h2>
    @if($result && $result['version'] === $version)
        <p class="font-medium text-teal-700">Jawaban tersimpan.
            @if($result['total']) {{ $result['correct'] }} dari {{ $result['total'] }} jawaban otomatis benar. @endif
            @if($result['essays']) Guru dapat meninjau jawaban esaimu. @endif
        </p>
        <p>Jika kamu mengerjakan ulang, hasil terbaru akan menggantikan hasil sebelumnya.</p>
    @endif
    @error('answers')<p role="alert" class="text-red-700">{{ $message }}</p>@enderror
    <form method="post" action="{{ route('student.materials.quiz',$item) }}" class="space-y-5">
        @csrf
        <input type="hidden" name="version" value="{{ $version }}">
        @foreach($item->quiz as $i => $q)
            <fieldset class="min-w-0 border-t border-blue-100 pt-3">
                <legend class="pr-3 font-semibold text-blue-700">Soal {{ $i+1 }} · {{ ['ESAI'=>'Esai','PG'=>'Pilihan ganda','PASANG'=>'Pilih gambar pasangan'][$q['type']] }}</legend>
                <p class="mb-3 whitespace-pre-wrap text-base font-medium">{{ $q['parts'][0]['text'] }}</p>
                @if($image = $q['parts'][0]['image'])
                    <img class="mb-4 max-h-64 rounded-xl" src="{{ $image }}" alt="Gambar soal {{ $i+1 }}">
                @endif
                @if($q['type'] === 'ESAI')
                    <textarea class="lesson-input" required maxlength="3000" rows="4" name="answers[{{ $i }}]" aria-label="Jawaban esai {{ $i+1 }}" placeholder="Tulis jawabanmu">{{ old('answers.'.$i) }}</textarea>
                @else
                    @php
                        $options = $q['type'] === 'PASANG' ? $pairs : array_combine(['A','B','C','D'],array_slice($q['parts'],1));
                    @endphp
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach($options as $value => $option)
                            @continue($option['text'] === '' && !$option['image'])
                            <label class="!mb-0 cursor-pointer rounded-xl border border-blue-100 p-3 transition hover:bg-blue-50 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                                <input type="radio" required name="answers[{{ $i }}]" value="{{ $value }}" @checked(old('answers.'.$i) === $value)>
                                {{ $q['type']==='PG' ? $value : $loop->iteration }}. {{ $option['text'] }}
                                @if($option['image'])<img class="mx-auto mt-2 max-h-40 rounded-lg" src="{{ $option['image'] }}" alt="Gambar pilihan {{ $loop->iteration }}">@endif
                            </label>
                        @endforeach
                    </div>
                @endif
            </fieldset>
        @endforeach
        <button class="lesson-btn primary w-full sm:w-auto">Kirim jawaban kuis</button>
    </form>
</section>
