import { writeFile } from "node:fs/promises";
import { login } from "./login.js";
import { getDashboard } from "./argo.js";
import { normalizzaDashboard } from "./normalizzaDashboard.js";
import { insertData } from "./insertData.js";
import { createDB } from "./db.js";


export async function main(credenziali) {
    const dashboard = await caricaDashboard(credenziali);
    if (!dashboard) return { successo: false };

    return { successo: true, idUtente: dashboard.data.dati[0].pk };
}

async function caricaDashboard(credenziali) {
    const { accessToken, authToken } = await login(credenziali.codScuola, credenziali.name, credenziali.password);
    if (!accessToken || !authToken) return null;

    const dashboard = await getDashboard(accessToken, authToken);
    if (!dashboard?.data?.dati?.[0]?.pk) throw new Error('Identificativo Argo non disponibile');
    return dashboard;
}

export async function sincronizza(credenziali, userId) {
    const dashboard = await caricaDashboard(credenziali);
    if (!dashboard) return { successo: false };

    const db = await createDB();
    try {
        const [utenti] = await db.execute(
            'SELECT id FROM users WHERE id = ? AND idArgo = ?',
            [userId, dashboard.data.dati[0].pk]
        );
        if (!utenti.length) throw new Error('Account Argo non associato all’utente');

        await insertData(normalizzaDashboard(dashboard), db, userId);
        await writeFile('dashboard-normalizzato.txt', JSON.stringify(dashboard, null, 2), 'utf8');
        return { successo: true };
    } finally {
        await db.end();
    }
}

