// Datas no formato que o sistema usa (Y-m-d), no fuso da loja.

/** Data daqui a N dias, em "AAAA-MM-DD". */
export function daquiA(dias, base = new Date()) {
    const data = new Date(base);
    data.setDate(data.getDate() + dias);
    return formatar(data);
}

/** Soma dias a uma data "AAAA-MM-DD". */
export function somarDias(iso, dias) {
    const [ano, mes, dia] = iso.split('-').map(Number);
    return daquiA(dias, new Date(ano, mes - 1, dia));
}

/** "AAAA-MM-DD" → "DD/MM" (como aparece nas mensagens do sistema). */
export function diaMes(iso) {
    const [, mes, dia] = iso.split('-');
    return `${dia}/${mes}`;
}

function formatar(data) {
    const mes = String(data.getMonth() + 1).padStart(2, '0');
    const dia = String(data.getDate()).padStart(2, '0');
    return `${data.getFullYear()}-${mes}-${dia}`;
}
