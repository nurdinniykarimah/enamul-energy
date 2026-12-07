<div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
        <thead class="table-light"><tr>@foreach ($headers as $h)<th class="text-nowrap">{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $r)
                <tr>@foreach ($r as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headers) }}" class="text-center text-secondary py-4">Tidak ada data pada rentang ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
