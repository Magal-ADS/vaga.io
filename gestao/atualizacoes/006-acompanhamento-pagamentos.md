# Atualização 06 — Acompanhamento e pagamentos manuais

Status: Concluída após aceite do usuário em 2026-11-30
Data do trabalho: 2026-11-30

## Objetivo

Permitir que o participante consulte a própria inscrição e que a organização registre pagamentos, isenções e comprovantes sem cobrança online.

## O que foi implementado

- Consulta pública pela página do evento e pela confirmação da inscrição. O resultado exige código de acompanhamento e telefone cadastrado, usa limite de tentativas e não distingue qual dado está incorreto.
- Resultado com situação da inscrição, pagamento da inscrição e da camiseta, valores, data e forma quando pagos, cores de estado e convite do WhatsApp apenas quando o link cadastrado é válido.
- Formulários administrativos no detalhe da inscrição para marcar pagamento como pago, não pago ou isento, registrar valor, forma, data, motivo de isenção e comprovante. Isenção de camiseta é bloqueada.
- Comprovantes PDF/JPG/PNG/WebP de até 5 MB em disco privado, visualizados ou baixados somente por administrador da organização e da inscrição correta.
- Isenções com motivo, autorizador e data em lista própria. A situação geral da inscrição e o pedido de camiseta acompanham a mudança de pagamento.
- Registro de auditoria das alterações de pagamento e histórico recente no detalhe. O painel mostra valor arrecadado e valor a receber, além das contagens existentes.
- Comando de anonimização ampliado para remover comprovantes privados da inscrição e camiseta após o prazo de guarda.

## Decisões de escopo

- A consulta pública mostra apenas o primeiro nome e os dados de situação e pagamento depois de confirmar código e telefone; saúde, endereço, contatos e fotos não aparecem.
- Meios de pagamento registrados pelo administrador precisam estar habilitados no evento. Não há gateway de pagamento, envio de cobrança nem chave PIX no banco de demonstração.
- A data do pagamento é digitada em `dd/mm/aaaa`, seguindo a preferência aprovada na inscrição; a consulta pública também usa máscara no telefone.
- A atualização automática da situação geral da inscrição acompanha pagamento ou isenção, exceto quando a inscrição já está cancelada. Edição operacional ampla de inscrições continua na atualização 07.
- Comprovantes anteriores são removidos do armazenamento privado quando substituídos ou quando o pagamento volta a não pago/isento. A auditoria conserva a mudança de estado sem guardar o arquivo antigo.

## Arquivos principais

`app/Http/Controllers/PublicTrackingController.php`, `app/Http/Controllers/Admin/PaymentController.php`, `app/Http/Controllers/Admin/PaymentReceiptController.php`, `app/Http/Controllers/Admin/ExemptionController.php`, `app/Http/Requests/UpdatePaymentRequest.php`, `app/Support/BrazilianPhone.php`, `app/Support/SafeWhatsappInvite.php`, `app/Support/TrackingCode.php`, `resources/views/events/tracking.blade.php`, `resources/views/events/registration-confirmation.blade.php`, `resources/views/components/seat-notice.blade.php`, `resources/views/components/payment-badge.blade.php`, `resources/views/admin/registrations/`, `resources/views/admin/exemptions/`, `routes/web.php` e `app/Console/Commands/AnonymizeEventRegistrations.php`.

## Verificações

`php artisan test`: 30 testes e 271 asserções passaram. Incluem código e telefone, isolamento entre organizações, pagamento e isenção, comprovante privado, auditoria, camiseta, atualização pública do estado e remoção de comprovantes na anonimização. `vendor/bin/pint --test`, build Vite e `git diff --check` passaram. Imagem Docker reconstruída, serviços saudáveis; evento e página de acompanhamento responderam HTTP 200. Templates Blade compilados e página de acompanhamento conferida visualmente em viewport de celular.

## Ajuste após revisão

O usuário considerou o código de acompanhamento longo e pediu um botão para copiá-lo. Novas inscrições agora recebem oito caracteres aleatórios, sem `0`, `1`, `I` e `O`, e a confirmação oferece **Copiar código** com retorno visual. A consulta continua aceitando códigos antigos de 12 e 16 caracteres; nenhum código já emitido foi alterado.

Após o ajuste, 30 testes e 271 asserções, build Vite, Pint e verificação de diff passaram. O Docker foi reconstruído e permaneceu saudável. A confirmação de um código antigo respondeu HTTP 200 e o clique real no botão no Chrome mostrou “Código copiado!”.

## Correção após teste de acompanhamento

O teste do usuário revelou uma ambiguidade em um código antigo: o código emitido contém o algarismo `0`, mas foi digitada a letra `O`. O telefone usado era o do participante e confere com o cadastro. A consulta agora tolera essa troca em códigos antigos de mais de oito caracteres, mantendo a exigência do telefone do participante e recusando resultados ambíguos. O formulário identifica explicitamente esse telefone como o informado em Dados pessoais. Os novos códigos de oito caracteres já evitam esses caracteres parecidos.

Após a correção, 31 testes e 283 asserções passaram; Pint e verificação de diff também passaram. A imagem Docker foi reconstruída e os serviços ficaram saudáveis. Uma consulta HTTP real com o código antigo digitado com `O` e o telefone cadastrado exibiu a inscrição sem erro.

## Ajuste do anexo no painel

Na revisão administrativa, o usuário não encontrou onde anexar comprovante porque o campo só aparecia depois de selecionar **Pago**. O campo agora fica visível nos formulários da inscrição e da camiseta, com indicação de que é liberado ao selecionar **Pago**; depois da escolha do arquivo, o nome aparece como confirmação. Forma e data do pagamento continuam obrigatórias para salvar como pago. Após a mudança, 31 testes e 283 asserções, build Vite e verificação de diff passaram. O Docker foi reconstruído, os serviços estão saudáveis e os templates Blade compilaram.

O usuário observou que o campo visível ainda não abria a seleção de arquivos enquanto a situação era **Não pago**, pois permanecia desabilitado. O anexo agora pode ser escolhido diretamente; selecionar um arquivo muda o formulário para **Pago** e revela forma e data obrigatórias. Se a situação voltar para **Não pago** ou **Isento**, a seleção do arquivo é limpa. Um teste de interação no Chrome confirmou que o campo está habilitado, a escolha altera a situação e a seleção é limpa ao retornar; 31 testes e 283 asserções, build Vite e verificação de diff passaram novamente. O Docker foi reconstruído.

## Aviso sobre garantia da vaga

O usuário definiu que o envio dos dados é apenas uma pré-inscrição: sem pagamento confirmado, a pessoa permanece em espera e a vaga não está garantida. A consulta pública e a tela inicial de confirmação agora mostram um aviso visual de **pré-inscrição em espera** nessa situação. Após o administrador registrar o pagamento da inscrição, o aviso muda para **vaga garantida**. Isenção autorizada também garante a vaga; inscrição cancelada mostra aviso próprio. Pagamento da camiseta não altera a garantia da vaga. A expressão “fila de espera” comunica a condição pendente; não há posição ou ordenação de fila nesta etapa.

As verificações cobriram as quatro situações e a transição de isento ou pago para não pago. A suíte completa passou com 31 testes e 303 asserções; Pint, build Vite e verificação de diff passaram. O Docker foi reconstruído, os serviços estão saudáveis e os templates Blade compilaram. Uma consulta HTTP real da inscrição pendente exibiu o aviso visual sem erro.

## Pendências

- Edição ampla de inscrições, eventos e demais ações administrativas: atualização 07.
- Arte, logo e convite real do WhatsApp dependem de cadastro pela organização.

## Aceite e encerramento

O usuário confirmou a conclusão em 2026-11-30 após revisar a consulta pública, o anexo de comprovantes e o aviso de pré-inscrição ou vaga garantida. A atualização 06 e a tarefa de proteção dos comprovantes foram marcadas como concluídas no plano; a próxima etapa é a 07 — operação administrativa.

Referência do commit de implementação: `2f25a1d`.
