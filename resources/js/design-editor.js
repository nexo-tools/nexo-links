// The Design form, live (H-nexolinks-10): a preview that follows every field
// before anything is saved, and a guard so leaving with unsaved changes asks
// first instead of dropping them in silence.
//
// The preview mirrors resources/views/pages/show.blade.php — the accent ring,
// the custom background and the ink picked from its brightness
// (Page::hasLightBackground, same YIQ formula). It is a sketch of the page, not
// the page: "View my page" is still the real thing.

const DARK_INK = '#171717';
const LIGHT_INK = '#fafafa';
const CARD_ON_CUSTOM = 'background-color: #ffffff; color: #171717';

// Page::hasLightBackground(): YIQ brightness of the (top) background color.
const isLight = (hex) => {
    const match = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(hex || '');

    if (!match) {
        return true;
    }

    const [r, g, b] = match.slice(1).map((part) => parseInt(part, 16));

    return (r * 299 + g * 587 + b * 114) / 1000 >= 128;
};

export default (initial) => ({
    ...initial,
    dirty: initial.dirty ?? false,
    sending: false,
    previewOpen: false,
    uploadedAvatar: null,
    uploadedBanner: null,

    init() {
        // Any edit marks the form. `input` covers typing, `change` the radios,
        // checkboxes, color pickers and files.
        ['input', 'change'].forEach((type) =>
            this.$el.addEventListener(type, () => {
                this.dirty = true;
            }),
        );

        // The browser's own "Leave site?" prompt: the only one that also covers
        // the back button, closing the tab and typing another address.
        window.addEventListener('beforeunload', (event) => {
            if (this.dirty && !this.sending) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    },

    submit() {
        this.sending = true;
    },

    discard() {
        this.dirty = false;
        window.location.reload();
    },

    pickImage(kind, event) {
        const file = event.target.files?.[0];
        const key = kind === 'avatar' ? 'uploadedAvatar' : 'uploadedBanner';

        if (this[key]) {
            URL.revokeObjectURL(this[key]);
        }

        this[key] = file ? URL.createObjectURL(file) : null;
    },

    get avatarUrl() {
        if (this.uploadedAvatar) return this.uploadedAvatar;

        return this.removeAvatar ? null : this.currentAvatar;
    },

    get bannerUrl() {
        if (this.uploadedBanner) return this.uploadedBanner;

        return this.removeBanner ? null : this.currentBanner;
    },

    get accent() {
        return this.themes[this.theme] ?? this.themes.default;
    },

    get accentStyle() {
        return `background-image: linear-gradient(135deg, ${this.accent.from}, ${this.accent.to})`;
    },

    get customBackground() {
        return this.backgroundType === 'solid' || this.backgroundType === 'gradient';
    },

    get lightInk() {
        return this.customBackground && !isLight(this.backgroundStart);
    },

    get backgroundStyle() {
        if (this.backgroundType === 'solid') {
            return `background: ${this.backgroundStart}; color: ${this.lightInk ? LIGHT_INK : DARK_INK}`;
        }

        if (this.backgroundType === 'gradient') {
            return `background: linear-gradient(160deg, ${this.backgroundStart}, ${this.backgroundEnd}); color: ${this.lightInk ? LIGHT_INK : DARK_INK}`;
        }

        return '';
    },

    get cardStyle() {
        return this.customBackground ? CARD_ON_CUSTOM : '';
    },

    get initialStyle() {
        if (!this.customBackground) return '';

        return this.lightInk
            ? `background-color: ${DARK_INK}; color: ${LIGHT_INK}`
            : `background-color: #ffffff; color: ${DARK_INK}`;
    },
});
