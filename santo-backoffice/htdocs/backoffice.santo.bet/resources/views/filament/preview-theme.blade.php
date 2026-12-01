<div x-data="{ state: $wire.$entangle('data') }" class="preview-sticky" >

    <div class="preview-container" x-bind:style="{
        '--primary-color': state.primary_color,
        '--bg-color': state.bg_color,
        '--surface-color': state.surface_color,
        '--text-color': state.text_color,
        '--font-family': state.font,
        '--border-radius': {
            '0px': '0px',
            '0.4rem': '0.28rem',
            '0.75rem': '0.4rem',
            '9999px': '9999px',
        }[state.border_radius],
    }">
        <div class="preview-top-message">
            Indique um amigo e ganhe $ 100,00 de comissão para cada amigo que convidar 💥
        </div>

        <div class="preview-header">
            <div class="preview-header-tabs">
                <div class="preview-header-tab" style="border-color: var(--primary-color)">
                    Cassino
                </div>
                <div class="preview-header-tab" style="opacity: .58">
                    Esportes
                </div>
            </div>

            <img src="{{ $this->config->logomarca }}" class="preview-logo">

            <div class="preview-header-right">
                <span class="preview-icon"></span>
                <div class="preview-button preview-button--primary">
                    Registre-se
                </div>
                <div class="preview-button">
                    Entrar
                </div>
            </div>
        </div>

        <div class="preview-main">
            <div class="preview-sidebar">
                <div class="preview-button preview-button--primary">
                    Ganhe $ 100,00
                </div>

                <div class="preview-sidebar-item">
                    Cassino
                </div>
                @foreach (['Esportivas', 'Todos os jogos', 'Jogos slot', 'Jogos ao vivo', 'Roleta Br', 'Cash Mania', 'Mines', 'Baccarat', 'Fortune Tiger', 'Fortune Mouse', 'Footbal Studio', 'E-Sports', 'Moto Grau', 'Aviator', 'Bac Bo'] as $item)
                    <div class="preview-sidebar-item">
                        <span class="preview-icon"></span>
                        <div class="">{{ $item }}</div>
                    </div>
                @endforeach
            </div>

            <div class="preview-content">
                <div class="preview-hero">
                    <div class="preview-hero-bg"></div>
                    <div class="preview-hero-button"></div>
                </div>

                <div class="preview-search">
                    <span class="preview-icon"></span>
                    Pesquisar por um jogo...
                </div>

                <div class="preview-recomended-section">
                    @for ($w = 0; $w < 3; $w++)
                        <div class="preview-recomended"></div>
                    @endfor
                </div>

                @foreach (['Recomendados', 'Top Games', 'Jogos Slot'] as $section)
                    <div class="preview-game-section">
                        <span>{{ $section }}</span>
                        <span class="preview-badge"></span>
                    </div>

                    <span class="preview-game-list">
                        @for ($i = 0; $i < 10; $i++)
                            <div class="preview-game"></div>
                        @endfor
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <style>
        [name="data.bg_color"] + label ,
        [name="data.surface_color"] + label,
        [name="data.text_color"] + label {
            height: 36px !important;
            width: 72px !important;
            overflow: hidden !important;
        }

        .preview-container {
            background-color: var(--bg-color);
            width: 100%;
            border: 1px solid #292929;
            border-radius: 5px;
            position: relative;
            overflow: hidden;
            font-family: var(--font-family);
            font-size: 0.48rem;
            user-select: none;
        }
        @media (max-width: 765px) {
            .preview-container {
                display: none;
            }
        }

        .preview-icon {
            background-color: #FFFFFF;
            border-radius: 9999px;
            width: var(--size, 10px);
            height: var(--size, 10px);
            opacity: 0.18;
            display: block
        }

        .preview-text {
            background: var(--text-color);
            border-radius: 3px;
            height: 6px;
            width: 60px;
            display: inline-block;
        }

        .preview-button {
            background-color: #fdffff1a;
            border-radius: var(--border-radius);
            padding: 2.5px 8px 3px;
            height: fit-content;
        }
        .preview-button--primary {
            background-color: var(--primary-color);
            color: white;
        }

        .preview-button .preview-text {
            display: block;
            width: 24px;
            height: 2px;
        }

        .preview-top-message {
            background-color: var(--primary-color);
            width: 100%;
            height: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 6.5px;
            color: white;
        }
        .preview-top-message .preview-text {
            background-color: #000;
            width: 40%;
            height: 3px;
            opacity: .6;
        }

        .preview-header {
            background-color: var(--surface-color);
            border-bottom: 1px solid #fdffff1a;
            width: 100%;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .preview-header-tabs {
            width: 20.4%;
            height: 100%;
            display: flex;
            margin-right: 1.2rem;
        }
        .preview-header-tab {
            border-bottom: 2px solid transparent;
            width: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .preview-header-tab .preview-text {
            width: 25px;
            height: 3px;
        }

        .preview-header-right {
            margin-left: auto;
            padding-right: 1.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .preview-logo {
            height: 0.7rem;
        }

        .preview-main {
            display: flex;
        }

        .preview-sidebar {
            background-color: var(--surface-color);
            border-right: 1px solid #ffffff1a;
            width: 25%;
            overflow: auto;
            flex-grow: 1;
            padding: 0.6rem;
        }
        .preview-sidebar-item {
            margin-bottom: 0.5rem;
            display: flex !important;
            align-items: center;
            gap: 0.36rem;
            font-size: 0.43rem;
            opacity: 0.8;
        }
        .preview-sidebar-item .preview-icon {
            opacity: 0.6;
        }
        .preview-sidebar .preview-button--primary {
            margin-bottom: 0.8rem;
            font-size: 6.6px;
            white-space: nowrap;
        }

        .preview-content {
            width: 100%;
            overflow: auto;
            flex-grow: 1;
            padding: 1.2rem;
            display: flex;
            flex-direction: column;
            gap: 0.7rem;
        }

        .preview-hero {
            background-color: #323637;
            border-radius: clamp(0px, var(--border-radius), 0.4rem);
            aspect-ratio: 554 / 205;
            width: 100%;
            position: relative;
            overflow: hidden;
        }
        .preview-hero-bg {
            background-color: var(--primary-color);
            opacity: 0.15;
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0px;
            left: 0px;
            z-index: 1;
        }
        .preview-hero-button {
            background-color: var(--primary-color);
            border-radius: var(--border-radius);
            position: absolute;
            width: 70px;
            height: 20px;
            top: 76px;
            left: 20px;
            z-index: 2;
        }

        .preview-search {
            background-color: #ffffff1c;
            border-radius: var(--border-radius);
            width: 100%;
            min-height: 26px;
            padding: 8px;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            color: #ffffff7d;
        }

        .preview-recomended-section {
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .preview-recomended {
            background-color: var(--primary-color);
            opacity: 0.18;
            border-radius: clamp(0px, var(--border-radius), 0.4rem);
            width: 33%;
            aspect-ratio: 362 / 103;
        }

        .preview-game-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: -0.3rem;
        }

        .preview-badge {
            background-color: var(--primary-color);
            border-radius: 9999px;
            width: 22px;
            height: 5px;
            opacity: .8;
        }

        .preview-game-list {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.56rem;
            overflow: hidden;
        }

        .preview-game {
            background-color: #ffffff0d;
            border-radius: clamp(0px, var(--border-radius), 0.4rem);
            aspect-ratio: 166 / 193;
            min-width: 60px;
            padding: 8px;
        }

        .preview-sticky {
            position: sticky;
            max-height: Calc(100vh - 64px - 40px);
            top: calc(64px + 15px);
            bottom: 20px;
            display: flex;
            flex-direction: column;
        }
    </style>
</div>
