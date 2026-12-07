@php $templates = \Illuminate\Support\Facades\DB::table('shift_templates')->orderBy('name')->get(); @endphp
@if ($templates->isNotEmpty())
    <div class="mt-3 col-md-4 px-0">
        <label class="form-label" for="tplPilih">Isi dari template shift</label>
        <select id="tplPilih" class="form-select">
            <option value="">Pilih template...</option>
            @foreach ($templates as $t)
                <option value="{{ $t->id }}" data-name="{{ $t->name }}" data-start="{{ substr($t->start_time, 0, 5) }}" data-end="{{ substr($t->end_time, 0, 5) }}" data-break="{{ $t->break_minutes }}">
                    {{ $t->name }} ({{ substr($t->start_time, 0, 5) }}-{{ substr($t->end_time, 0, 5) }})
                </option>
            @endforeach
        </select>
    </div>
    <script>
        document.getElementById('tplPilih').addEventListener('change', function () {
            var o = this.options[this.selectedIndex];
            if (!o.value) { return; }
            document.getElementById('f_shift_name').value = o.dataset.name;
            document.getElementById('f_start_time').value = o.dataset.start;
            document.getElementById('f_end_time').value = o.dataset.end;
            document.getElementById('f_break_minutes').value = o.dataset.break;
        });
    </script>
@endif
