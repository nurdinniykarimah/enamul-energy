<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                @foreach ($columns as $column)
                    <th scope="col" class="text-nowrap">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows ?? [] as $row)
                <tr>
                    @foreach ($columns as $i => $column)
                        <td>{{ $row[$i] ?? 'Belum ditentukan' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}" class="text-center text-secondary py-5">Belum ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
