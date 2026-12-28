
import { createHash } from "node:crypto";

function creaIdentificatoreCompito(compito) {
    const valore = [
        compito.lezioneId,
        compito.dataConsegna,
        compito.testo
    ].join("|");

    return createHash("sha256").update(valore).digest("hex");
}

export async function insertData(dati, db, userId) {

    for (const materia of dati.materie) {
        await db.execute(
            `INSERT INTO materie (nome, fa_media, argo_id, user_id)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                nome = VALUES(nome),
                fa_media = VALUES(fa_media)`,
            [
                materia.nome,
                materia.faMedia,
                materia.id,
                userId
            ]
        );
    }

    for (const compito of dati.compiti) {
        const identificatore = creaIdentificatoreCompito(compito);

        const [materia] = await db.execute(
            `SELECT id FROM materie WHERE argo_id = ? AND user_id = ?`,
            [compito.materiaId, userId]
        );
        if (!materia.length) throw new Error('Materia del compito non trovata');

        await db.execute(
            `INSERT INTO compiti
            (lezione_argo_id, materia_id, testo, data_consegna, identificatore, user_id)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                materia_id = VALUES(materia_id),
                testo = VALUES(testo),
                data_consegna = VALUES(data_consegna)`,
            [
                compito.lezioneId,
                materia[0].id,
                compito.testo,
                compito.dataConsegna,
                identificatore,
                userId
            ]
        );
    }

    for (const voto of dati.voti) {
        const [materia] = await db.execute(
            `SELECT id FROM materie WHERE argo_id = ? AND user_id = ?`,
            [voto.materiaId, userId]
        );
        if (!materia.length) throw new Error('Materia del voto non trovata');

        await db.execute(
            `INSERT INTO voti
            (materia_id, data, voto_argo_id, commento, descrizione, valore, user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            materia_id = VALUES(materia_id),
            data = VALUES(data),
            commento = VALUES(commento),
            descrizione = VALUES(descrizione),
            valore = VALUES(valore)`,
            
            [
                materia[0].id,
                voto.data,
                voto.id,
                voto.commento,
                voto.descrizione ?? null,
                voto.valore,
                userId
            ]
        );

    }
}
