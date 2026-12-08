// Pequenas ajudas na tela. O site funciona sem isto; aqui só fica mais fácil de usar.

// Escolha do horário no perfil do profissional
document.querySelectorAll("[data-agendar]").forEach((form) => {
  const resumo = form.querySelector("[data-resumo]");
  const texto = form.querySelector("[data-resumo-texto]");
  const botao = form.querySelector("[data-confirmar-agendamento]");
  const diasSemana = ["domingo", "segunda", "terça", "quarta", "quinta", "sexta", "sábado"];
  const meses = ["jan", "fev", "mar", "abr", "mai", "jun", "jul", "ago", "set", "out", "nov", "dez"];

  function atualizar() {
    const dia = form.querySelector('input[name="data"]:checked')?.value;
    form.querySelectorAll(".horarios").forEach((bloco) => {
      bloco.hidden = bloco.dataset.dia !== dia;
    });
    // Horário marcado em outro dia não vale
    form.querySelectorAll('input[name="hora"]:checked').forEach((h) => {
      if (h.dataset.dia !== dia) h.checked = false;
    });
    const hora = form.querySelector('input[name="hora"]:checked')?.value;
    if (dia && hora) {
      const d = new Date(`${dia}T12:00:00`);
      texto.textContent = `${diasSemana[d.getDay()]}, ${d.getDate()} de ${meses[d.getMonth()]} às ${hora}`;
      resumo.classList.add("pronto");
      botao.disabled = false;
    } else {
      texto.textContent = "Escolha um horário acima.";
      resumo.classList.remove("pronto");
      botao.disabled = true;
    }
  }
  form.addEventListener("change", atualizar);
  atualizar();
});

// Cadastro: campos do profissional só aparecem para profissional
document.querySelectorAll("[data-cadastro]").forEach((form) => {
  const bloco = form.querySelector("[data-so-profissional]");
  const atualizar = () => {
    const profissional = form.querySelector('input[name="tipo"]:checked')?.value === "profissional";
    bloco.hidden = !profissional;
    bloco.querySelectorAll("select, input[name=registro], input[name=cidade], input[name=uf]").forEach((campo) => {
      campo.required = profissional;
    });
  };
  form.addEventListener("change", atualizar);
  atualizar();
});

// Meus horários: ligar/desligar dia e adicionar/remover faixas
document.querySelectorAll("[data-agenda]").forEach((form) => {
  form.addEventListener("change", (ev) => {
    if (ev.target.matches("[data-liga-dia]")) {
      ev.target.closest(".dia-semana").classList.toggle("dia-desligado", !ev.target.checked);
    }
  });
  form.addEventListener("click", (ev) => {
    const adicionar = ev.target.closest("[data-adicionar-faixa]");
    const remover = ev.target.closest("[data-remover-faixa]");
    if (adicionar) {
      const faixas = adicionar.closest("[data-faixas]");
      const ultima = faixas.querySelectorAll("[data-faixa]");
      const nova = ultima[ultima.length - 1].cloneNode(true);
      const [ini, fim] = nova.querySelectorAll('input[type="time"]');
      ini.value = "14:00";
      fim.value = "18:00";
      faixas.insertBefore(nova, adicionar);
      ini.focus();
    }
    if (remover) {
      const faixas = remover.closest("[data-faixas]");
      if (faixas.querySelectorAll("[data-faixa]").length > 1) {
        remover.closest("[data-faixa]").remove();
      } else {
        // Último horário do dia: desliga o dia em vez de apagar
        const liga = remover.closest(".dia-semana").querySelector("[data-liga-dia]");
        liga.checked = false;
        liga.dispatchEvent(new Event("change", { bubbles: true }));
      }
    }
  });
});

// Pede confirmação antes de ações como cancelar
document.querySelectorAll("form[data-confirmar]").forEach((form) => {
  form.addEventListener("submit", (ev) => {
    if (!window.confirm(form.dataset.confirmar)) ev.preventDefault();
  });
});

// Filtros da busca: muda e já busca
document.querySelectorAll("[data-auto-enviar]").forEach((campo) => {
  campo.addEventListener("change", () => campo.form.requestSubmit());
});

// Conversa: começa mostrando as mensagens mais recentes
document.querySelectorAll(".chat-mensagens").forEach((lista) => {
  lista.scrollTop = lista.scrollHeight;
});
