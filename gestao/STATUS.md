# Estado do projeto

Atualizado em: 2026-12-02

## Última entrega concluída

**Atualização 07 — gestão de eventos e identidade visual (segundo recorte).** Concluída em 2026-12-01 após aceite do usuário, no commit `579f099`. O painel permite criar, editar, publicar e excluir eventos sem registros vinculados; a página do primeiro retiro usa a paleta e uma arte conceito adaptada. A etapa 07 continua aberta para as demais ações do painel. Registro: [007 — Operação administrativa](atualizacoes/007-operacao-administrativa.md).

## Próxima atualização

**Atualização 07 — continuidade da operação administrativa.** Inscrições e as demais ações operacionais do painel seguem pendentes. Registro: [007 — Operação administrativa](atualizacoes/007-operacao-administrativa.md).

## Em andamento

A atualização 06A — publicação inicial no Dokploy — recebeu o código até `72eb353` em 2026-12-01, com implantação saudável e migrations aplicadas; ainda aguarda o teste do acesso pelo usuário e seu aceite para encerramento. O banco de produção não recebeu dados fictícios e já contém um evento criado pelo painel. Registro: [006A — Publicação no Dokploy](atualizacoes/006a-publicacao-dokploy.md). A arte oficial final do primeiro retiro ainda depende do arquivo corrigido da cliente; a composição adaptada permanece na página pública até o upload. Os dados do evento estão em [Referência do Retiro de Carnaval 2027](REFERENCIA-RETIRO-2027.md).

Em 2026-12-01, o recorte das etapas 07, 08 e 09 — imagens da camiseta e das medidas, controle do grupo de WhatsApp, tamanhos e pedidos de camiseta, e PWA instalável — foi publicado no Dokploy após autorização do usuário. As duas migrations foram aplicadas e o PWA passou na verificação de instalação do Chrome no domínio HTTPS. Ainda depende de teste funcional e aceite do usuário; patrocinadores, relatórios e outras ações da etapa 07 seguem pendentes. Registros: [007](atualizacoes/007-operacao-administrativa.md), [008](atualizacoes/008-camisetas-patrocinadores-relatorios.md) e [009](atualizacoes/009-pwa-acabamento.md).

Um novo recorte urgente da etapa 07 foi publicado no Dokploy em 2026-12-01, no commit `72eb353`: o administrador pode escolher separadamente quais fotos serão obrigatórias em cada evento. A migration foi aplicada em produção e os eventos anteriores conservaram as três opções ativas por padrão. O teste funcional e o aceite do usuário ainda estão pendentes. Registro: [007 — Operação administrativa](atualizacoes/007-operacao-administrativa.md).

A atualização 06B foi publicada no Dokploy em 2026-12-01, no commit `053a442`: recuperação do código de acompanhamento pelo telefone do participante ou de um responsável, e telefone do participante opcional quando ele não possuir número. A migration foi aplicada e as páginas novas responderam HTTP 200; o teste funcional e o aceite do usuário ainda estão pendentes. Registro: [006B — Recuperação e telefone opcional](atualizacoes/006b-recuperacao-e-telefone-opcional.md).

Na revisão da etapa 08, o usuário identificou que “Sim” não aparecia no pedido de camiseta da inscrição porque o evento de produção estava sem tamanhos ativos. Em 2026-12-01, a pedido do usuário, foram cadastrados em produção os tamanhos infantis 02, 04, 06, 08, 10, 12, 14 e 16, conforme a arte de medidas enviada. A inscrição pública passou a mostrar “Sim” e os oito tamanhos. Posteriormente, foram adicionados os tamanhos adultos P, M, G e GG. Registro: [008 — Camisetas](atualizacoes/008-camisetas-patrocinadores-relatorios.md).

O upload separado de tabelas de medidas infantil, adulto e baby look foi publicado no Dokploy em 2026-12-01, no commit `9b2f281`, com migration aplicada e contêiner saudável. A tabela atual foi preservada como infantil. As artes de adulto e baby look também estão cadastradas no evento. O teste funcional e o aceite do usuário ainda estão pendentes. Registro: [008 — Camisetas](atualizacoes/008-camisetas-patrocinadores-relatorios.md).

O usuário enviou em 2026-12-01 as tabelas de medidas normal e baby look e confirmou P, M, G e GG para adultos. A classificação dos tamanhos por categoria e a restrição do baby look aos tamanhos adultos foram publicadas no Dokploy no commit `de119fe`. A migration foi aplicada antes do deploy; os oito tamanhos anteriores foram classificados como infantis, e os quatro adultos foram cadastrados depois. As artes já estavam no evento e foram preservadas após conferência visual. As páginas públicas mostram as três tabelas e os 12 tamanhos; `/up` respondeu HTTP 200. O aceite do usuário segue pendente. Registro: [008 — Camisetas](atualizacoes/008-camisetas-patrocinadores-relatorios.md).

O recorte 05B acrescentou à etapa “Perfil e saúde” uma pergunta obrigatória sobre remédio de uso contínuo e pede o nome do remédio quando a resposta for “Sim”. O commit `6c08efa` foi publicado no Dokploy em 2026-12-01, com migration aplicada, contêiner saudável e pergunta visível na inscrição pública. No navegador, “Sim” abriu o campo obrigatório e “Não” o ocultou e limpou. O aceite do usuário segue pendente. Registro: [005B — Remédio de uso contínuo](atualizacoes/005b-medicacao-continua.md).

O usuário apontou que o seletor de camiseta ainda precisava do modelo Infantil. O terceiro modelo foi publicado no Dokploy em 2026-12-02, no commit `adf6102`: Infantil mostra apenas 02 a 16; Normal e Baby look mostram P, M, G e GG. Confirmação e painel exibem o modelo correto. A aplicação ficou saudável e os dois formulários foram conferidos em navegador com largura de celular. O aceite do usuário segue pendente. Registro: [008 — Camisetas](atualizacoes/008-camisetas-patrocinadores-relatorios.md).

## Como manter este arquivo

Atualize este resumo quando o usuário confirmar a conclusão de uma atualização. O histórico detalhado fica em `atualizacoes/`; tarefas e ordem ficam em `PLANO.md`.
