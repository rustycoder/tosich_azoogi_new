<style>
html, body {
    height: 100%;
    overflow-x: hidden;
    overflow-y: auto;
}

.trade-screen {
    min-height: 100vh;
    min-height: 100dvh;
    display: grid;
    place-items: center;
    padding: 64px 24px 48px;
    position: relative;
    overflow: hidden;
    background: var(--bg);
}

.trade-screen::before {
    content: "";
    position: absolute;
    inset: 0;
    background-image: url('/assets/hero02.jpg');
    background-size: cover;
    background-position: center;
    opacity: .08;
    pointer-events: none;
}

.trade-back {
    position: absolute;
    top: 24px;
    left: 28px;
    z-index: 2;
    font-size: var(--fs-kicker);
    letter-spacing: .18em;
    text-transform: uppercase;
    color: var(--muted);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: color .3s, gap .3s;
}

.trade-back:hover {
    color: var(--accent);
    gap: 12px;
}

.trade-inner {
    position: relative;
    z-index: 1;
    width: min(540px, 100%);
    display: flex;
    flex-direction: column;
    align-items: center;
}

.trade-inner.is-narrow {
    width: min(460px, 100%);
}

.trade-inner .brand {
    margin-bottom: 28px;
}

.trade-inner .brand img {
    width: clamp(150px, 34vw, 220px);
    height: auto;
    display: block;
}

.trade-card {
    width: 100%;
    background: var(--pure-bg);
    border: 1px solid var(--line);
    padding: 32px;
}

.trade-card .kicker {
    margin-bottom: 8px;
}

.trade-card .h2 {
    font-size: clamp(26px, 3vw, 34px);
    margin: 0 0 12px;
}

.trade-card .lead-copy {
    margin: 0 0 24px;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.6;
}

.trade-tabs {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border-bottom: 1px solid var(--line);
    margin: -8px -32px 24px;
}

.trade-tab-btn {
    background: none;
    border: 0;
    border-bottom: 2px solid transparent;
    padding: 14px 16px;
    font: inherit;
    font-size: var(--fs-kicker);
    letter-spacing: .14em;
    text-transform: uppercase;
    color: var(--muted);
    cursor: pointer;
    transition: color .2s, border-color .2s;
}

.trade-tab-btn.is-active {
    color: var(--ink);
    border-bottom-color: var(--accent);
}

.trade-form {
    display: grid;
    gap: 16px;
}

.trade-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.trade-form .form-group {
    display: grid;
    gap: 7px;
}

.trade-form label {
    font-size: var(--fs-kicker);
    letter-spacing: .08em;
    text-transform: uppercase;
    font-weight: 500;
    color: var(--ink);
}

.trade-form input[type="text"],
.trade-form input[type="email"],
.trade-form input[type="password"],
.trade-form input[type="tel"],
.trade-form select,
.trade-form textarea {
    width: 100%;
    border: 1px solid var(--line);
    background: var(--bg);
    color: var(--ink);
    padding: 12px 14px;
    font: inherit;
    font-size: 15px;
    border-radius: 4px;
    outline: none;
    transition: border-color .25s ease, box-shadow .25s ease;
}

.trade-form input[readonly] {
    opacity: .75;
    cursor: not-allowed;
}

.trade-form input:focus,
.trade-form select:focus,
.trade-form textarea:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(103, 208, 78, 0.2);
}

.trade-form .btn.primary {
    width: 100%;
    margin-top: 6px;
    justify-content: center;
}

.trade-form-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 13px;
    color: var(--muted);
}

.trade-form-foot a {
    color: var(--ink);
    border-bottom: 1px solid transparent;
    transition: color .2s, border-color .2s;
}

.trade-form-foot a:hover {
    color: var(--accent);
    border-bottom-color: var(--accent);
}

.trade-error {
    font-size: 12px;
    color: #e74c3c;
    margin: 0;
}

.trade-alert {
    padding: 14px 16px;
    border-radius: 4px;
    margin-bottom: 20px;
    font-size: 14px;
    line-height: 1.5;
    border: 1px solid rgba(103, 208, 78, 0.4);
    background: rgba(103, 208, 78, 0.08);
    color: var(--ink);
}

.trade-alert.is-error {
    border-color: rgba(231, 76, 60, 0.45);
    background: rgba(231, 76, 60, 0.08);
}

.trade-meta {
    margin-top: 28px;
    font-size: var(--fs-kicker);
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--muted);
    text-align: center;
}

.trade-meta a {
    color: var(--ink);
}

@media (max-width: 640px) {
    .trade-screen {
        padding: 60px 16px 32px;
    }

    .trade-card {
        padding: 24px 20px;
    }

    .trade-tabs {
        margin: -4px -20px 20px;
    }

    .trade-form-row {
        grid-template-columns: 1fr;
    }
}
</style>
