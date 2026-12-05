"""Grava o tutorial do menu Relatórios com legendas incorporadas.

Requer Playwright, imageio-ffmpeg, Google Chrome e uma conta administrativa local
de demonstração. As credenciais são recebidas por variáveis de ambiente.
"""

import os
import subprocess
import tempfile
from pathlib import Path

import imageio_ffmpeg
from playwright.sync_api import sync_playwright


BASE_URL = os.getenv("VAGA_TUTORIAL_URL", "http://localhost:8082")
EMAIL = os.environ["VAGA_TUTORIAL_EMAIL"]
PASSWORD = os.environ["VAGA_TUTORIAL_PASSWORD"]
OUTPUT = Path(__file__).with_name("menu-relatorios.mp4")


def caption(page, number, title, description, focus, seconds=8):
    page.evaluate(
        """({number, title, description, focus}) => {
            document.querySelectorAll('.tutorial-focus').forEach((element) => element.classList.remove('tutorial-focus'));
            const target = document.querySelector(focus);
            if (target) target.classList.add('tutorial-focus');
            document.querySelector('#tutorial-number').textContent = `PASSO ${number}`;
            document.querySelector('#tutorial-title').textContent = title;
            document.querySelector('#tutorial-description').textContent = description;
        }""",
        {"number": number, "title": title, "description": description, "focus": focus},
    )
    page.wait_for_timeout(seconds * 1000)


with tempfile.TemporaryDirectory(prefix="vaga-tutorial-") as temporary, sync_playwright() as playwright:
    browser = playwright.chromium.launch(
        executable_path="/usr/bin/google-chrome",
        headless=True,
        args=["--no-sandbox"],
    )
    login_context = browser.new_context()
    login_page = login_context.new_page()
    login_page.goto(f"{BASE_URL}/admin/login")
    login_page.locator("#email").fill(EMAIL)
    login_page.locator("#password").fill(PASSWORD)
    login_page.get_by_role("button", name="Entrar").click()
    login_page.wait_for_url("**/admin/dashboard")
    session = login_context.storage_state()
    login_context.close()

    context = browser.new_context(
        viewport={"width": 1600, "height": 900},
        device_scale_factor=1,
        record_video_dir=temporary,
        record_video_size={"width": 1600, "height": 900},
        storage_state=session,
    )
    page = context.new_page()
    page.goto(f"{BASE_URL}/admin/reports", wait_until="networkidle")
    page.locator("#type").wait_for()
    page.add_style_tag(content="""
        .tutorial-focus { outline: 4px solid #f0a328 !important; outline-offset: 5px; border-radius: 8px; }
        #tutorial-caption { position: fixed; right: 30px; bottom: 35px; z-index: 1000; width: 455px;
            padding: 25px 28px 29px; background: #183e60; border: 3px solid #f0a328; border-radius: 18px;
            box-shadow: 0 18px 50px #10283b77; color: white; font-family: Arial, sans-serif; }
        #tutorial-number { display: block; margin-bottom: 12px; color: #ffce71; font-size: 18px; font-weight: 800; letter-spacing: .12em; }
        #tutorial-title { margin: 0 0 12px; color: white; font: 700 29px/1.2 Arial, sans-serif; }
        #tutorial-description { margin: 0; color: white; font: 24px/1.38 Arial, sans-serif; }
    """)
    page.evaluate("""() => {
        const box = document.createElement('aside');
        box.id = 'tutorial-caption';
        box.setAttribute('aria-label', 'Legenda do tutorial');
        box.innerHTML = '<span id="tutorial-number"></span><h2 id="tutorial-title"></h2><p id="tutorial-description"></p>';
        document.body.appendChild(box);
    }""")

    caption(page, "1 de 14", "Abra Relatórios", "No topo do painel, clique em Relatórios. Aqui você escolhe a lista e baixa o arquivo.", 'a[href$="/admin/reports"]', 9)

    reports = [
        ("registrations_unpaid", "Inscrições não pagas", "Mostra participantes com pagamento da inscrição pendente."),
        ("registrations_paid", "Inscrições pagas", "Mostra apenas as inscrições cujo pagamento foi confirmado."),
        ("registrations_all", "Todas as inscrições", "Reúne pagos, pendentes e isentos. A coluna Pagamento mostra a situação de cada um."),
        ("shirts_all", "Todas as camisetas", "Inclui pedidos feitos na inscrição e pedidos avulsos, com modelo, tamanho e quantidade."),
        ("shirts_paid", "Camisetas pagas", "Mostra somente pedidos de camiseta com pagamento confirmado."),
        ("shirts_unpaid", "Camisetas não pagas", "Mostra pedidos de camiseta que ainda têm pagamento pendente."),
        ("medications", "Uso de medicamento", "Lista quem informou remédio de uso contínuo e o nome do medicamento. Compartilhe apenas com a equipe autorizada."),
    ]
    for step, (value, title, description) in enumerate(reports, start=2):
        page.locator("#type").select_option(value)
        caption(page, f"{step} de 14", title, description, "#type", 9)

    page.locator("#type").select_option("registrations_all")
    page.locator("#event").select_option(index=1)
    caption(page, "9 de 14", "Escolha o evento", "Selecione um evento para ver só os registros dele. Deixe Todos os eventos para reunir tudo.", "#event", 10)
    page.locator("#event").select_option("")

    page.locator("#order").select_option("alphabetical")
    caption(page, "10 de 14", "Ordem alfabética", "Os nomes aparecem de A a Z. Essa opção ajuda a localizar uma pessoa rapidamente.", "#order", 9)
    page.locator("#order").select_option("registration")
    caption(page, "11 de 14", "Ordem de inscrição", "Os registros aparecem pela data da inscrição ou do pedido, dos mais antigos para os mais novos.", "#order", 10)

    page.locator("#format").select_option("xlsx")
    caption(page, "12 de 14", "Formato Excel", "Escolha Excel (.xlsx) se quiser abrir a lista como planilha e trabalhar com os dados.", "#format", 9)
    page.locator("#format").select_option("pdf")
    caption(page, "13 de 14", "Formato PDF", "Escolha PDF (.pdf) se quiser um documento pronto para consultar ou imprimir.", "#format", 9)

    caption(page, "14 de 14", "Baixe o relatório", "Confira suas escolhas e clique em Baixar relatório. O arquivo vai para os downloads do navegador.", 'button[type="submit"]', 10)
    with page.expect_download() as download_info:
        page.get_by_role("button", name="Baixar relatório").click()
    download = download_info.value
    download.save_as(Path(temporary) / "exemplo.pdf")
    caption(page, "FINAL", "Relatório baixado", "Para criar outra lista, mude as opções e clique em Baixar relatório novamente.", "#type", 8)

    video = page.video
    context.close()
    source = video.path()
    browser.close()
    subprocess.run(
        [imageio_ffmpeg.get_ffmpeg_exe(), "-y", "-i", source, "-c:v", "libx264", "-crf", "20", "-preset", "medium", "-pix_fmt", "yuv420p", "-movflags", "+faststart", "-an", str(OUTPUT)],
        check=True,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.PIPE,
    )

print(f"Vídeo criado: {OUTPUT}")
