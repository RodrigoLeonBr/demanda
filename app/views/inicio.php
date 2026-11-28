<h1>Hoje</h1>
<p class="texto-sec">O Painel do Dia chega no Sprint 3. Esta página valida navegação, fontes e temas.</p>

<section class="cartao" aria-labelledby="t-sem">
  <h2 id="t-sem">Semáforo de prazo</h2>
  <ul class="amostra">
    <li><span class="sem sem-neutro">D-12 · 09/12</span></li>
    <li><span class="sem sem-sem-prazo">Sem prazo</span></li>
    <li><span class="sem sem-atencao">D-5 · 02/12</span></li>
    <li><span class="sem sem-critico">Hoje</span></li>
    <li><span class="sem sem-atrasado">Atrasada 1 dia</span></li>
  </ul>
</section>

<section class="cartao" aria-labelledby="t-blocos">
  <h2 id="t-blocos">Cores dos blocos</h2>
  <ul class="amostra">
    <?php for ($n = 0; $n <= 12; $n++): ?>
      <li class="chip-bloco bloco-<?= $n ?>">paleta <?= $n ?></li>
    <?php endfor ?>
  </ul>
</section>