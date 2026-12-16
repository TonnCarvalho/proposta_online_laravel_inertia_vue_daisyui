export function maskDate(value) {
    value = value.replace(/\D/g, '');
    value = value.slice(0, 10);

    value = value.replace(/(\d{2})(\d)/, '$1/$2');
    value = value.replace(/(\d{2})(\d)/, '$1/$2');

    return value;
}

export function maskCpf(value) {
    value = value.replace(/\D/g, '');
    value = value.slice(0, 11);

    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');

    return value;
}

export function maskPhone(value) {
    value = value.replace(/\D/g, '');
    value = value.slice(0, 11);

    value = value.replace(/(\d{2})(\d)/, '($1) $2');
    value = value.replace(/(\d{5})(\d)/, '$1-$2');

    return value;
}

export function maskMoney(value) {
    if (value === null || value === undefined || value === '') {
        return ''
    }

    // Número vindo da API: formata direto
    if (typeof value === 'number') {
        return value.toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })
    }

    // String digitada em input: mantém só os dígitos e divide por 100
    const digits = String(value).replace(/\D/g, '')

    if (!digits) {
        return ''
    }

    return (Number(digits) / 100).toLocaleString('pt-BR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })
}

export function maskTaxa(value) {
    value = value.replace(/\D/g, '')

    if (!value) {
        return '';
    }

    value = value.slice(0, 3);
    value = value.replace(/(\d{1})(\d)/, '$1.$2');

    return value
}