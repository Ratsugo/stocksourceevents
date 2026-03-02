# Stock Source Events

OXID-Modul zum Publizieren von Bestandsaenderungen an die Stock-API.

## Zweck

Das Modul haengt sich in relevante Artikel-Operationen ein und sendet bei Bestandsaenderungen ein Event an den Endpoint `ac=stock_event`.

## Konfiguration (OXID Modul-Einstellungen)

- `blStockEventsEnabled`: Versand aktivieren/deaktivieren
- `sStockEventApiUrl`: Ziel-URL der Stock-API
- `sStockEventApiKey`: Bearer-Token fuer die API
- `sStockEventHmacSecret`: optionaler HMAC-Secret fuer `X-Stock-Signature`
- `iStockEventTimeout`: HTTP Timeout in Sekunden

## Entwicklerhinweis

Dieses Verzeichnis ist ein eigenes Git-Repository und wird im Stock-Workspace separat versioniert.
