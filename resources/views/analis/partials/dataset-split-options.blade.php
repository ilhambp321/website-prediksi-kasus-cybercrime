<optgroup label="Per Split Dataset (Training 70% &amp; Testing 30%)">
    @foreach ($splitOptions as $optKey => $optInfo)
        @if ($optInfo['split'] !== 'all')
            <option value="{{ $optKey }}" @selected($datasetSelection === $optKey)>
                {{ $optInfo['label'] }} ({{ $optInfo['desc'] }})
            </option>
        @endif
    @endforeach
</optgroup>
<optgroup label="Gabungan 100% (Train 70% + Test 30%)">
    @foreach ($splitOptions as $optKey => $optInfo)
        @if ($optInfo['split'] === 'all')
            <option value="{{ $optKey }}" @selected($datasetSelection === $optKey)>
                {{ $optInfo['label'] }} ({{ $optInfo['desc'] }})
            </option>
        @endif
    @endforeach
</optgroup>
