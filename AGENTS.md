# Rotina de trabalho do Vaga.io

Esta rotina vale para qualquer agente que trabalhe neste repositório.

## Antes de começar uma atualização

1. Leia `gestao/STATUS.md` para saber qual foi a última entrega concluída e qual é a próxima.
2. Leia `gestao/PLANO.md` e o registro da última entrega indicado no status.
3. Confira `git status --short` para preservar alterações existentes.
4. Para implementar uma etapa, consulte somente as seções pertinentes de `CONSTRUCAO.md`. Não leia o documento inteiro por padrão.
5. Explique ao usuário, em poucas linhas, o ponto de partida e o que será feito na etapa atual.

## Durante a atualização

- Use `CONSTRUCAO.md` como referência de requisitos e `gestao/PLANO.md` como sequência de trabalho. O protótipo atual é uma referência visual e funcional; ele não comprova que os requisitos da nova arquitetura foram entregues.
- Registre decisões ou mudanças de escopo relevantes no arquivo da etapa em `gestao/atualizacoes/`. Não sobrescreva o histórico de etapas anteriores.
- Se a etapa revelar trabalho adicional, acrescente-o ao plano no ponto apropriado e indique a origem da decisão.

## Quando o usuário disser que a atualização foi concluída

1. Crie ou finalize o registro da etapa em `gestao/atualizacoes/`, com data, resumo, arquivos principais, verificações feitas, pendências e referência do commit, se houver.
2. Em `gestao/PLANO.md`, marque **somente** os itens efetivamente concluídos com `[x]` e texto riscado (`~~assim~~`). Preserve itens parciais ou pendentes sem riscar.
3. Atualize `gestao/STATUS.md` com a última entrega concluída, a próxima etapa e o link para o registro.
4. Confira se status, plano e registro concordam entre si. Não declare uma etapa concluída apenas porque o código foi escrito; aguarde a confirmação do usuário.

Use datas no formato `AAAA-MM-DD`. Os registros são do projeto e devem permanecer versionados com o código.
