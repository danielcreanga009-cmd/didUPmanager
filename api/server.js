
import express from 'express';
import { main, sincronizza } from './index.js';

const app = express();
const PORT = 3000;

app.use(express.json());

app.post('/verify-argo', async (req, res) => {
    const { name, password, codScuola } = req.body;
    if (!credenzialiValide({ name, password, codScuola })) {
        return res.status(422).json({ valid: false });
    }
    try {
        const risultato = await main({ name, password, codScuola });
        if (!risultato.successo) return res.status(401).json({ valid: false });
        return res.json({ valid: true, idUtenteArgo: risultato.idUtente });
    } catch (error) {
        return res.status(500).json({ error: 'Verifica non riuscita' });
    }
});

function credenzialiValide(dati) {
    return [dati.name, dati.password, dati.codScuola]
        .every((valore) => typeof valore === 'string' && valore.length > 0);
}

app.post('/sinc', async (req, res) => {
    const { name, password, codScuola, user_id } = req.body;
    if (!credenzialiValide({ name, password, codScuola }) || !Number.isSafeInteger(user_id) || user_id <= 0) {
        return res.status(422).json({ success: false });
    }
    try {
        const risultato = await sincronizza({ name, password, codScuola }, user_id);
        return res.status(risultato.successo ? 200 : 401).json({ success: risultato.successo });
    } catch (error) {
        return res.status(500).json({ error: 'Sincronizzazione non riuscita' });
    }
});

app.listen(PORT, '127.0.0.1', () => {
    console.log(`Server avviato sulla porta ${PORT}`);
});
