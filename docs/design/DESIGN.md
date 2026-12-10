# Sistema visual — Balcão em Ordem

## Racional

O estoque de um pequeno negócio tem matéria, etiquetas e marcas de conferência. “Balcão em Ordem” traduz esse contexto em superfícies de papel quente, tinta verde-floresta e um acento de cobre restrito a limiares de reposição. O verde comunica operação estável; âmbar sinaliza atenção; vermelho fica reservado a erro/risco. A paleta é multidimensional para que status nunca dependa apenas de matiz.

Tipografia de sistema mantém o protótipo offline. Georgia aparece somente em títulos curtos, com contraste editorial discreto; Trebuchet/Segoe concentra rótulos e dados para leitura prática. Números tabulares ajudam a comparar saldo e quantidade.

Espaçamento base de 4px, com os passos 4/8/12/16/24/32/48. Controles usam raio pequeno e previsível (5px); painéis, 8px; pills só para estado. A sombra é rara, usada para separar um nível elevado, não para envolver todo conteúdo. Divisórias e espaço fazem a maior parte da organização.

Movimento de 120–180ms só para resposta de botão e foco, sem transições de layout; `prefers-reduced-motion` elimina o movimento. Breakpoints 600px e 900px orientam reorganização de formulário, navegação e tabelas; conteúdo limita-se a 1280px para leitura em desktop.

## Variáveis CSS

```css
:root {
  color-scheme: light;
  --canvas: #F3F1EA;
  --surface: #FFFEFA;
  --surface-muted: #E8E6DC;
  --ink: #202A26;
  --muted: #56645D;
  --line: #D3D5C9;
  --forest: #245A45;
  --forest-hover: #194735;
  --forest-soft: #E0ECE4;
  --copper: #A64F2B;
  --copper-soft: #F5E5D9;
  --amber: #76520A;
  --amber-soft: #F4E9C8;
  --danger: #9C342B;
  --danger-soft: #F7E4E0;
  --success: #245A45;
  --success-soft: #E0ECE4;
  --focus: #155E75;
  --font-display: Georgia, 'Times New Roman', serif;
  --font-body: 'Trebuchet MS', 'Segoe UI', sans-serif;
  --text-caption: .75rem;
  --text-small: .875rem;
  --text-body: 1rem;
  --text-lead: 1.125rem;
  --text-title: 1.5rem;
  --text-display: 2rem;
  --text-numeric: 2.25rem;
  --space-1: .25rem;
  --space-2: .5rem;
  --space-3: .75rem;
  --space-4: 1rem;
  --space-6: 1.5rem;
  --space-8: 2rem;
  --space-12: 3rem;
  --radius-control: 5px;
  --radius-panel: 8px;
  --radius-pill: 999px;
  --shadow-raised: 0 3px 12px rgb(32 42 38 / 8%);
  --focus-ring: 0 0 0 3px rgb(21 94 117 / 24%);
  --motion-quick: 120ms;
  --motion-normal: 180ms;
  --motion-easing: cubic-bezier(.2,.7,.2,1);
  --bp-mobile: 600px;
  --bp-tablet: 900px;
  --content-max: 1280px;
}
```

**Contraste e validação:** pares de texto/estado foram escolhidos para contraste AA estimado, mas precisam de aferição numérica e teste de alto zoom na Fase 2. `design-tokens.json` é a fonte estruturada; variáveis são o contrato de CSS a incorporar após aprovação.
