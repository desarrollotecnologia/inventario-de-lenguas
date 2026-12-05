<style>
    :root {
        --brand-rose: #f9dff8;
        --brand-green: #7ce8ad;
        --bg: #050807;
        --surface: rgba(6, 18, 14, 0.88);
    }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        min-height: 100vh;
        min-height: 100dvh;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        padding: 1.5rem;
        font-family: ui-sans-serif, system-ui, sans-serif;
        background: var(--bg);
        color: #f4fffa;
    }
    .card {
        width: 100%;
        max-width: 22rem;
        padding: 1.75rem 1.5rem;
        border-radius: 1.25rem;
        background: var(--surface);
        border: 1px solid color-mix(in srgb, var(--brand-green) 35%, transparent);
        box-shadow:
            0 0 0 1px color-mix(in srgb, var(--brand-rose) 12%, transparent) inset,
            0 24px 56px rgba(0, 0, 0, 0.55);
    }
    h1 {
        font-size: 1.25rem;
        font-weight: 700;
        margin: 0 0 0.65rem;
        text-align: center;
    }
    .hint {
        margin: 0 0 1.15rem;
        font-size: 0.82rem;
        line-height: 1.45;
        opacity: 0.82;
        text-align: center;
    }
    label {
        display: block;
        font-size: 0.8rem;
        font-weight: 600;
        margin-bottom: 0.35rem;
        color: color-mix(in srgb, #f4fffa 88%, transparent);
    }
    .field { margin-bottom: 1rem; }
    input[type="text"],
    input[type="email"],
    input[type="password"] {
        width: 100%;
        padding: 0.6rem 0.75rem;
        border-radius: 0.5rem;
        border: 1px solid color-mix(in srgb, var(--brand-green) 40%, #1a3d2e);
        background: rgba(0, 0, 0, 0.35);
        color: #f4fffa;
        font-size: 0.95rem;
    }
    .password-wrap input { padding-right: 2.85rem; }
    input:focus {
        outline: 2px solid var(--brand-green);
        outline-offset: 2px;
    }
    .password-wrap { position: relative; }
    .toggle-password {
        position: absolute;
        right: 0.35rem;
        top: 50%;
        transform: translateY(-50%);
        margin: 0;
        padding: 0.35rem 0.5rem;
        border: none;
        border-radius: 0.35rem;
        background: color-mix(in srgb, var(--brand-green) 18%, transparent);
        color: var(--brand-green);
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        line-height: 1.2;
    }
    .toggle-password:hover {
        background: color-mix(in srgb, var(--brand-green) 28%, transparent);
    }
    .error {
        color: #fca5a5;
        font-size: 0.8rem;
        margin-top: 0.35rem;
    }
    .flash-ok {
        margin: 0 0 1rem;
        padding: 0.65rem 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.82rem;
        line-height: 1.45;
        color: #e8fff4;
        border: 1px solid color-mix(in srgb, var(--brand-green) 45%, transparent);
        background: color-mix(in srgb, var(--brand-green) 12%, rgba(0, 0, 0, 0.35));
    }
    .flash-info {
        margin: 0 0 1rem;
        padding: 0.65rem 0.75rem;
        border-radius: 0.5rem;
        font-size: 0.82rem;
        line-height: 1.45;
        color: #ffe4e4;
        border: 1px solid color-mix(in srgb, #ffb4b4 45%, transparent);
        background: color-mix(in srgb, #5c1a1a 45%, rgba(0, 0, 0, 0.35));
    }
    button[type="submit"] {
        width: 100%;
        cursor: pointer;
        padding: 0.65rem 1rem;
        border-radius: 9999px;
        border: 1px solid color-mix(in srgb, var(--brand-green) 50%, #fff);
        background: linear-gradient(145deg, var(--brand-green), color-mix(in srgb, var(--brand-green) 78%, #1a5c40));
        color: #04261c;
        font-weight: 600;
        font-size: 0.95rem;
    }
    button[type="submit"]:hover { filter: brightness(1.05); }
    .back {
        display: block;
        text-align: center;
        margin-top: 1.25rem;
        font-size: 0.875rem;
        color: var(--brand-rose);
        text-decoration: none;
    }
    .back:hover { text-decoration: underline; }
    .forgot-link {
        display: block;
        text-align: center;
        margin: 0.85rem 0 0;
        font-size: 0.82rem;
        font-weight: 600;
        color: color-mix(in srgb, var(--brand-green) 85%, #fff);
        text-decoration: none;
    }
    .forgot-link:hover { text-decoration: underline; }
</style>
