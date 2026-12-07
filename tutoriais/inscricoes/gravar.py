"""Grava o tutorial de busca de inscrições com legendas incorporadas.

Usa uma cópia temporária do SQLite local com dados de demonstração. Requer
Playwright, imageio-ffmpeg, Google Chrome e PHP; não altera o banco original.
"""

import os
import shutil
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
OUTPUT = Path(__file__).with_name("encontrar-inscricoes.mp4")
EMAIL = "tutorial-inscricoes@vaga.test"
PASSWORD = "tutorial-local-2026"


def free_port():
    with socket.socket() as listener:
        listener.bind(("127.0.0.1", 0))
        return listener.getsockname()[1]


def caption(page, number, title, description, focus, seconds=7, placement="bottom"):
    page.evaluate(
        """({number, title, description, focus, placement}) => {
            document.querySelectorAll('.tutorial-focus').forEach(el => el.classList.remove('tutorial-focus'));
            const target = document.querySelector(focus);
            if (target) target.classList.add('tutorial-focus');
            const box = document.querySelector('#tutorial-caption');
            box.style.top = placement === 'top' ? '90px' : '';
            box.style.bottom = placement === 'top' ? 'auto' : '35px';
            box.querySelector('#tutorial-number').textContent = number;
            box.querySelector('#tutorial-title').textContent = title;
            box.querySelector('#tutorial-description').textContent = description;
        }""",
        {"number": number, "title": title, "description": description, "focus": focus, "placement": placement},
    )
    page.wait_for_timeout(seconds * 1000)


def decorate(page):
    page.add_style_tag(
        content="""
            .tutorial-focus {outline: 4px solid #f0a328 !important; outline-offset: 5px; border-radius: 8px;}
            #tutorial-caption {position: fixed; right: 30px; bottom: 35px; z-index: 1000; width: 470px;
                pointer-events: none;
                padding: 24px 28px; background: #183e60; border: 3px solid #f0a328; border-radius: 18px;
                box-shadow: 0 18px 50px #10283b77; color: white; font-family: Arial, sans-serif;}
            #tutorial-number {display: block; margin-bottom: 10px; color: #ffce71; font-size: 18px;
                font-weight: 800; letter-spacing: .12em;}
            #tutorial-title {margin: 0 0 10px; color: white; font: 700 29px/1.2 Arial, sans-serif;}
            #tutorial-description {margin: 0; color: white; font: 24px/1.38 Arial, sans-serif;}
        """
    )
    page.evaluate(
        """() => {
            const box = document.createElement('aside');
            box.id = 'tutorial-caption';
            box.setAttribute('aria-label', 'Legenda do tutorial');
            box.innerHTML = '<span id="tutorial-number"></span><h2 id="tutorial-title"></h2><p id="tutorial-description"></p>';
            document.body.appendChild(box);
        }"""
    )


with tempfile.TemporaryDirectory(prefix="vaga-inscricoes-") as temporary:
    temp = Path(temporary)
    database = temp / "tutorial.sqlite"
    with sqlite3.connect(ROOT / "database/database.sqlite") as source, sqlite3.connect(database) as target:
        source.backup(target)

    password_hash = subprocess.check_output(
        ["php", "-r", f"echo password_hash('{PASSWORD}', PASSWORD_BCRYPT);"],
        text=True,
    )
    with sqlite3.connect(database) as db:
        user_id = db.execute("SELECT id FROM users ORDER BY id LIMIT 1").fetchone()[0]
        registration_id = db.execute(
            "SELECT id FROM registrations WHERE is_demo = 1 AND status = 'pending' AND joined_group = 0 ORDER BY id LIMIT 1"
        ).fetchone()[0]
        db.execute("UPDATE users SET email = ?, password = ? WHERE id = ?", (EMAIL, password_hash, user_id))
        db.execute(
            "UPDATE registrations SET full_name = ?, created_at = ? WHERE id = ?",
            ("Marina de Exemplo", "2020-01-01 00:00:00", registration_id),
        )

    port = free_port()
    base_url = f"http://127.0.0.1:{port}"
    env = os.environ.copy()
    env.update(
        {
            "APP_ENV": "local",
            "APP_NAME": "Vaga.io",
            "APP_URL": base_url,
            "DB_CONNECTION": "sqlite",
            "DB_DATABASE": str(database),
            "SESSION_DRIVER": "file",
        }
    )
    server = subprocess.Popen(
        ["php", "artisan", "serve", "--no-reload", "--host=127.0.0.1", f"--port={port}"],
        cwd=ROOT,
        env=env,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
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
            browser = playwright.chromium.launch(
                executable_path="/usr/bin/google-chrome", headless=True, args=["--no-sandbox"]
            )
            login = browser.new_context()
            login_page = login.new_page()
            login_page.goto(f"{base_url}/admin/login")
            login_page.locator("#email").fill(EMAIL)
            login_page.locator("#password").fill(PASSWORD)
            login_page.get_by_role("button", name="Entrar").click()
            login_page.wait_for_url("**/admin/dashboard")
            session = login.storage_state()
            login.close()

            context = browser.new_context(
                viewport={"width": 1600, "height": 900},
                device_scale_factor=1,
                record_video_dir=temporary,
                record_video_size={"width": 1600, "height": 900},
                storage_state=session,
            )
            page = context.new_page()
            page.goto(f"{base_url}/admin/registrations?group_status=missing", wait_until="networkidle")
            decorate(page)
            caption(
                page, "1 DE 8", "Por que parecia sumir?",
                "Antes, ao marcar alguém como Já entrou, a lista Ainda não entrou deixava de mostrar essa inscrição.",
                ".registration-list-summary", 8,
            )

            page.goto(f"{base_url}/admin/registrations", wait_until="networkidle")
            decorate(page)
            caption(
                page, "2 DE 8", "Há mais de uma página",
                "A lista mostra 20 inscrições por página. Nomes antigos podem estar na página seguinte.",
                ".registration-list-summary", 7,
            )

            page.locator("#q").fill("Marina")
            caption(
                page, "3 DE 8", "Busque em todas",
                "Digite parte do nome ou o código. A busca procura em todas as páginas e ignora os filtros.",
                ".registration-search", 7,
            )
            page.get_by_role("button", name="Buscar em todas").click()
            page.wait_for_url("**/admin/registrations?q=Marina")
            decorate(page)
            page.evaluate("window.scrollBy(0, 300)")
            caption(
                page, "4 DE 8", "Inscrição encontrada",
                "Marina aparece mesmo sendo antiga. Abra a ficha para conferir a situação do grupo.",
                ".registration-card", 7, "top",
            )

            page.locator(f"a[href$='/admin/registrations/{registration_id}']").click()
            page.wait_for_url(f"**/admin/registrations/{registration_id}")
            decorate(page)
            caption(
                page, "5 DE 8", "Confirme a entrada",
                "Na ficha, o campo Grupo mostra Ainda não entrou. Clique em Confirmar entrada no grupo.",
                "aside form button[type=submit]", 7,
            )
            page.get_by_role("button", name="Confirmar entrada no grupo").click()
            page.wait_for_load_state("networkidle")
            decorate(page)
            caption(
                page, "6 DE 8", "O aviso explica",
                "A confirmação informa que a inscrição passou para Já entrou e saiu da lista Ainda não entrou.",
                ".admin-success", 8,
            )

            page.get_by_role("link", name="Ver a lista correspondente").click()
            page.wait_for_url("**/admin/registrations?group_status=joined")
            decorate(page)
            caption(
                page, "7 DE 8", "Onde encontrar depois",
                "Use Já entrou, Mostrar todas as ativas ou a busca rápida. A inscrição continua salva.",
                ".registration-list-summary", 6,
            )

            page.locator("#q").fill("Marina")
            page.get_by_role("button", name="Buscar em todas").click()
            page.wait_for_url("**/admin/registrations?q=Marina")
            decorate(page)
            page.evaluate("window.scrollBy(0, 300)")
            caption(
                page, "8 DE 8", "Ela continua salva",
                "A busca encontra Marina e mostra Já entrou no grupo. O filtro só mudou onde a ficha aparece.",
                ".registration-card", 8, "top",
            )

            video = page.video
            context.close()
            source = video.path()
            browser.close()
            subprocess.run(
                [
                    imageio_ffmpeg.get_ffmpeg_exe(), "-y", "-i", source,
                    "-c:v", "libx264", "-crf", "20", "-preset", "medium",
                    "-pix_fmt", "yuv420p", "-movflags", "+faststart", "-an", str(OUTPUT),
                ],
                check=True,
                stdout=subprocess.DEVNULL,
                stderr=subprocess.PIPE,
            )
    finally:
        server.terminate()
        try:
            server.wait(timeout=5)
        except subprocess.TimeoutExpired:
            server.kill()
            server.wait()

print(f"Vídeo criado: {OUTPUT}")
