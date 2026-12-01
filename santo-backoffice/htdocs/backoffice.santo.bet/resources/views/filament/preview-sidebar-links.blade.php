<div x-data="{ state: $wire.$entangle('data') }" class="sidebar-sticky" >
    <div class="text-sm font-medium leading-6 text-gray-950 dark:text-white" style="margin-bottom:0.5rem">
        Preview
    </div>

    <div class="sidebar">
        <div class="sidebar-section section-buttons">
            <template x-for="(button, _) in state.buttons">
                <a x-bind:href="button.url" class="sidebar-button" x-bind:style="{ backgroundColor: button.color ?? undefined }">
                    <span x-text="button.name"></span>
                    <span class="sidebar-button-icon" x-text="' '+ (button.icon ?? '') +' '"></span>
                </a>
            </template>
        </div>

        <template x-for="(group, _) in state.groups">
            <section class="sidebar-section">
                <div class="sidebar-heading">
                    <span x-text="group.name"></span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path fill="#fff" d="M201.4 374.6c12.5 12.5 32.8 12.5 45.3 0l160-160c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L224 306.7 86.6 169.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3l160 160z"></path></svg>
                </div>
                <div class="section-content">
                    <template x-for="(link, _) in group.links">
                        <a x-bind:href="link.url" class="sidebar-item">
                            <img
                                x-bind:src="'/images/icons/' + link.icon + '.svg'"
                                x-bind:style="{ opacity: link.icon ? 1 : 0 }"
                                class="sidebar-item-icon"
                            >
                            <span x-text="link.name"></span>
                        </a>
                    </template>
                </div>
            </section>
        </template>
    </div>

    <style>
        .sidebar-sticky {
            position: sticky;
            max-height: Calc(100vh - 64px - 40px);
            top: calc(64px + 15px);
            bottom: 20px;
            display: flex;
            flex-direction: column;
        }
        @media (max-width: 765px) {
            .sidebar-sticky {
                display: none;
            }
        }
        .sidebar {
            background-color: #212425;
            border-radius: 0.6rem;
            width: 100%;
            overflow: auto;
            flex-grow: 1
        }
        .sidebar-section {
            padding: 1.2rem 0.95rem;
        }
        .sidebar-section:not(:last-child) {
            margin-bottom: 0.3rem;

        }
        .sidebar-heading {
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            user-select: none;
            margin-bottom: .5rem;
        }
        .sidebar-heading svg {
            width: 1em;
            height: 1em;
            opacity: 0.65;
            transition: transform 0.3s, opacity 0.3s;
            transform: rotate(180deg);
        }
        .section-content {
            display: flex;
            flex-direction: column;
            gap: 0;
            margin-left: -0.625rem;
            margin-right: -0.625rem;
            transition: height 0.3s;
            overflow: hidden;
        }
        .sidebar-item {
            pointer-events: none !important;

            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.625rem;
            font-weight: 500;
            cursor: pointer;
            opacity: 0.7;
            text-decoration: none;
            border-radius: 0.5rem;
            transition: opacity 0.3s, background-color 0.3s, transform 0.3s;
        }
        .sidebar-item-icon {
            width: 1.5rem;
            height: 1.5rem;
        }

        .sidebar-button {
            background-color: rgba(var(--primary-500), var(--tw-bg-opacity));
            background-image: linear-gradient(to top, rgb(255 255 255 / 0.15), rgb(0 0 0 / 0.15));
            padding: 0.8rem 0.9rem 0.7rem;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.625rem;
            text-decoration: none !important;
            text-shadow: 0px 1px 1px rgba(0, 0, 0, 0.2);
            transition: opacity 0.3s, transform 0.3s;
            width: 100%;
            min-height: 47px;
            font-weight: 600;
            font-size: 0.84rem;
            overflow: hidden;
            user-select: none;
            color: white;
            border-radius: {{ $this->configs->border_radius}};
        }
        .sidebar-button::after {
            background-image: linear-gradient(to right, transparent, white, transparent);
            filter: blur(1.4px);
            mix-blend-mode: overlay;
            height: 4px;
            position: absolute;
            bottom: 0;
            left: 20%;
            right: 20%;
            content: '';
        }
        .sidebar-button:not(:last-child) {
            margin-bottom: 0.7rem;
        }
        .sidebar-button-icon {
            font-size: 1.25rem;
            line-height: 1rem;
            transform: translateY(-2px);
        }

        .choices__list.choices__list--dropdown {
            width: 280px;
        }
        .choices__list.choices__list--dropdown .choices__item--selectable {
            font-size: 1.6rem;
        }
    </style>
</div>
