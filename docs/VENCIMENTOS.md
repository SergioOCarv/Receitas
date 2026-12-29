# Vencimentos do projeto Bom Bocado (Receitas)

O que vence neste projeto. Lido pela tela "Projetos" do ERP-IPSim. **Nunca** escreva aqui chave, senha ou token.
"Vence em": `AAAA-MM-DD`, `a preencher` ou `não vence`. "Renova sozinho": `sim` ou `não`.

| O que vence | Vence em | Renova sozinho | Onde renovar |
|---|---|---|---|
| Chave da API do Claude (`bom-bocado`) | 2027-07-01 | não | platform.claude.com, em API keys; trocar no `.env` da raiz e no de produção, com a data em `IA_CHAVE_VENCE_EM` |
| Certificado HTTPS do endereço público (Tailscale Funnel) | 2027-02-25 | sim | o Tailscale renova sozinho |
| Acesso do notebook ao Tailscale | não vence | não | login.tailscale.com, em Machines |
