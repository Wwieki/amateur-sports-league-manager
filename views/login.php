<h1>Logowanie do systemu</h1>

<div class="box">
    <form method="post" action="index.php?page=login" class="simple-form">
        <div class="field">
            <label for="email">Adres e-mail:</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="field">
            <label for="password">Hasło:</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit">Zaloguj</button>
    </form>
</div>

<div class="box">
    <h2>Konta testowe (Prototyp #1)</h2>
    <p>W pierwszym prototypie każde konto po zalogowaniu działa w trybie tylko do odczytu (tak samo jak konto gościa). Hasło dla wszystkich kont to: <code>password</code></p>

    <table class="simple-table">
        <thead>
            <tr>
                <th>Rola</th>
                <th>E-mail</th>
                <th>Hasło</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Organizator Ligi</td>
                <td><code>organizator@liga.local</code></td>
                <td><code>password</code></td>
            </tr>
            <tr>
                <td>Trener Drużyny</td>
                <td><code>trener@liga.local</code></td>
                <td><code>password</code></td>
            </tr>
            <tr>
                <td>Sędzia</td>
                <td><code>sedzia@liga.local</code></td>
                <td><code>password</code></td>
            </tr>
            <tr>
                <td>Administrator</td>
                <td><code>admin@liga.local</code></td>
                <td><code>password</code></td>
            </tr>
        </tbody>
    </table>
</div>
