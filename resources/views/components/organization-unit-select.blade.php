@props(['units', 'selected' => null, 'placeholder' => null])

{{-- Liste des unités groupées par type : cours régionales des comptes, puis chambres. --}}
<select {{ $attributes->merge(['class' => 'rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500']) }}>
    @if ($placeholder)
        <option value="">{{ $placeholder }}</option>
    @endif
    @foreach ($units->groupBy(fn ($unit) => $unit->type->value) as $group)
        <optgroup label="{{ $group->first()->type->groupLabel() }}">
            @foreach ($group as $unit)
                <option value="{{ $unit->id }}" @selected((string) $selected === (string) $unit->id)>{{ $unit->name }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
