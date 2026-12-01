@php
$options = [
    '#00ACFF' => 'Azul',
    '#5bdd65' => 'Verde',
    '#FFDC19' => 'Dourado',
    '#FF8026' => 'Laranja',
    '#FF1F25' => 'Vermelho',
    '#A42EFF' => 'Roxo',
];
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        x-data="{ state: $wire.$entangle('{{ $getStatePath() }}') }"
        class="theme-selector"
    >
        @foreach ($options as $key => $value)
            <label
                class="theme-option"
                :class="{ 'selected': state === '{{ $key }}' }"
            >
                <img src="{{ asset("/images/themes/$value.png") }}" class="theme-option__image">
                <div class="theme-option__name">
                    <input
                        type="radio"
                        x-model="state"
                        value="{{ $key }}"
                    >
                    <div style="flex-grow:1">{{ $value }}</div>
                    @if ($key === $getState())
                        <span>Atual</span>
                    @endif
                </div>
            </label>
        @endforeach
    </div>

    <style>
        .theme-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.2rem;
        }
        .theme-option {
            border: 1px solid #444444;
            border-radius: 0.5rem;
            overflow: hidden;
        }
        .theme-option.selected {
            border-color: #0078d4;
            box-shadow: 0 0 0 1px #0078d4;
        }
        .theme-option__image {
            width: 100%;
            height: auto;
            object-fit: cover;
            margin-bottom: 6px;
        }
        .theme-option__name {
            border-top: 1px solid #444444;
            padding: 0.6rem 0.8rem;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .theme-option__name > span {
            background-color: #444444;
            border-radius: 0.5rem;
            font-size: 0.7rem;
            padding: 4px 8px;
        }
    </style>
</x-dynamic-component>
