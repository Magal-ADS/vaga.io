"""Grava o tutorial legendado com uma cópia temporária do SQLite local.

Requer Playwright, imageio-ffmpeg, Google Chrome e PHP. Não altera o banco
original e usa apenas dados fictícios.
"""

import os
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.request
from pathlib import Path

import imageio_ffmpeg
from playwright.sync_api import sync_playwright


ROOT = Path(__file__).resolve().parents[2]
OUTPUT = Path(__file__).with_name("liberacao-idade.mp4")
EMAIL = "tutorial-idade@vaga.test"
PASSWORD = "tutorial-local-2026"


def free_port():
    with socket.socket() as listener:
        listener.bind(("127.0.0.1", 0))
        return listener.getsockname()[1]


def decorate(page):
    page.add_style_tag(content="""
        .tutorial-focus {outline: 4px solid #f0a328 !important; outline-offset: 5px; border-radius: 8px;}
        #tutorial-caption {position: fixed; right: 30px; bottom: 28px; z-index: 1000; width: 480px;
            pointer-events: none; padding: 22px 26px; background: #183e60; border: 3px solid #f0a328;
            border-radius: 18px; box-shadow: 0 18px 50px #10283b77; color: white; font-family: Arial, sans-serif;}
        #tutorial-number {display: block; margin-bottom: 8px; color: #ffce71; font-size: 17px;
            font-weight: 800; letter-spacing: .12em;}
        #tutorial-title {margin: 0 0 9px; color: white; font: 700 29px/1.2 Arial, sans-serif;}
        #tutorial-description {margin: 0; color: white; font: 23px/1.36 Arial, sans-serif;}
    """)
    page.evaluate("""() => {
        const box = document.createElement('aside');
        box.id = 'tutorial-caption';
        box.setAttribute('aria-label', 'Legenda do tutorial');
        box.innerHTML = '<span id="tutorial-number"></span><h2 id="tutorial-title"></h2><p id="tutorial-description"></p>';
        document.body.appendChild(box);
    }""")


def caption(page, number, title, description, focus, seconds=6):
    page.evaluate("""({number, title, description, focus}) => {
        document.querySelectorAll('.tutorial-focus').forEach(el => el.classList.remove('tutorial-focus'));
        const target = document.querySelector(focus);
        if (target) target.classList.add('tutorial-focus');
        document.querySelector('#tutorial-number').textContent = number;
        document.querySelector('#tutorial-title').textContent = title;
        document.querySelector('#tutorial-description').textContent = description;
    }""", {"number": number, "title": title, "description": description, "focus": focus})
    page.wait_for_timeout(seconds * 1000)


with tempfile.TemporaryDirectory(prefix="vaga-idade-") as temporary:
    temp = Path(temporary)
    database = temp / "tutorial.sqlite"
    with sqlite3.connect(ROOT / "database/database.sqlite") as source, sqlite3.connect(database) as target:
        source.backup(target)

    port = free_port()
    base_url = f"http://127.0.0.1:{port}"
    env = os.environ.copy()
    env.update({
        "APP_ENV": "local", "APP_NAME": "Vaga.io", "APP_URL": base_url,
        "DB_CONNECTION": "sqlite", "DB_DATABASE": str(database), "SESSION_DRIVER": "file",
    })
    subprocess.run(["php", "artisan", "migrate", "--force"], cwd=ROOT, env=env, check=True,
                   stdout=subprocess.DEVNULL)
    password_hash = subprocess.check_output(
        ["php", "-r", f"echo password_hash('{PASSWORD}', PASSWORD_BCRYPT);"], text=True,
    )
    with sqlite3.connect(database) as db:
        event_id, event_slug, organization_id, organization_slug = db.execute("""
            SELECT e.id, e.slug, o.id, o.slug FROM events e
            JOIN organizations o ON o.id = e.organization_id ORDER BY e.id LIMIT 1
        """).fetchone()
        user_id = db.execute("SELECT id FROM users WHERE organization_id = ? ORDER BY id LIMIT 1",
                             (organization_id,)).fetchone()[0]
        db.execute("UPDATE users SET email = ?, password = ? WHERE id = ?", (EMAIL, password_hash, user_id))
        db.execute("""UPDATE events SET minimum_age = 12, status = 'published', registrations_open = 1,
                   starts_on = '2027-02-05', ends_on = '2027-02-09' WHERE id = ?""", (event_id,))

    server = subprocess.Popen(
        ["php", "artisan", "serve", "--no-reload", "--host=127.0.0.1", f"--port={port}"],
        cwd=ROOT, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
    )
    try:
        for attempt in range(50):
            try:
                urllib.request.urlopen(f"{base_url}/up", timeout=2).close()
                break
            except Exception:
                if server.poll() is not None:
                    raise RuntimeError("O servidor local encerrou antes da gravação.")
                time.sleep(0.2)
        else:
            raise RuntimeError("O servidor local não iniciou a tempo.")

        with sync_playwright() as playwright:
            browser = playwright.chromium.launch(executable_path="/usr/bin/google-chrome", headless=True,
                                                 args=["--no-sandbox"])
            login = browser.new_context()
            login_page = login.new_page()
            login_page.goto(f"{base_url}/admin/login")
            login_page.locator("#email").fill(EMAIL)
            login_page.locator("#password").fill(PASSWORD)
            login_page.get_by_role("button", name="Entrar").click()
            login_page.wait_for_url("**/admin/dashboard")
            session = login.storage_state()
            login.close()

            context = browser.new_context(viewport={"width": 1600, "height": 900}, device_scale_factor=1,
                                          record_video_dir=temporary, record_video_size={"width": 1600, "height": 900},
                                          storage_state=session)
            page = context.new_page()
            page.goto(f"{base_url}/admin/events/{event_id}", wait_until="networkidle")
            decorate(page)
            caption(page, "1 DE 8", "Abra o evento", "Em Eventos, abra o retiro e clique em Liberar idade.",
                    "a[href$='/age-exceptions']", 6)

            page.get_by_role("link", name="Liberar idade").click()
            page.wait_for_load_state("networkidle")
            decorate(page)
            caption(page, "2 DE 8", "Escolha a idade", "Informe a idade que a criança terá no primeiro dia do evento.",
                    "#authorized_age", 6)
            page.locator("#authorized_age").fill("11")
            page.locator("#duration_minutes").select_option("60")
            caption(page, "3 DE 8", "Defina a validade", "Escolha 30 minutos, 1 hora ou 1 dia. O prazo começa ao gerar o código.",
                    "#duration_minutes", 6)
            page.locator("#reason").fill("Participação excepcional aprovada pela coordenação do retiro.")
            caption(page, "4 DE 8", "Registre a justificativa", "Explique a decisão sem escrever dados pessoais da criança. Depois, gere o código.",
                    "#reason", 6)
            page.get_by_role("button", name="Gerar código").click()
            page.wait_for_load_state("networkidle")
            code = page.locator(".age-code-value").inner_text().strip()
            decorate(page)
            caption(page, "5 DE 8", "Envie o código", "Copie e envie à família. O código só aparece aqui uma vez.",
                    ".age-code-result", 7)
            page.evaluate("document.querySelector('#age-exception-history').scrollIntoView()")
            caption(page, "6 DE 8", "Acompanhe a liberação", "A lista mostra validade, uso e justificativa. Um código ainda válido pode ser cancelado.",
                    "#age-exception-history", 6)

            page.goto(f"{base_url}/o/{organization_slug}/e/{event_slug}/inscricao", wait_until="networkidle")
            decorate(page)
            page.locator("#birth_date").fill("06/02/2015")
            caption(page, "7 DE 8", "A família informa o nascimento", "A idade é calculada pela data de nascimento no início do evento.",
                    "#birth_date", 6)
            page.locator("#age_exception_code").fill(code)
            caption(page, "8 DE 8", "A família informa o código", "Digite o código e envie a inscrição antes do vencimento. A autorização dos responsáveis continua obrigatória.",
                    "#age_exception_code", 8)

            video = page.video
            context.close()
            source = video.path()
            browser.close()
            subprocess.run([
                imageio_ffmpeg.get_ffmpeg_exe(), "-y", "-i", source, "-c:v", "libx264", "-crf", "20",
                "-preset", "medium", "-pix_fmt", "yuv420p", "-movflags", "+faststart", "-an", str(OUTPUT),
            ], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.PIPE)
    finally:
        server.terminate()
        try:
            server.wait(timeout=5)
        except subprocess.TimeoutExpired:
            server.kill()
            server.wait()

print(f"Vídeo criado: {OUTPUT}")
