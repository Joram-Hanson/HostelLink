<!-- Pop-up for giving an approved booking a room (both dashboards) -->
<dialog class="staff-dialog" id="roomDialog">
    <form class="dialog-form" id="roomForm" method="dialog">
        <h2>Assign a room</h2>
        <p id="roomDialogText">Pick a free room of the requested type.</p>
        <label for="roomSelect">Room</label>
        <select id="roomSelect" class="inline-select" required></select>
        <p class="form-message" id="roomMessage" role="status"></p>
        <div class="dialog-actions">
            <button type="button" class="secondary-button" data-close-dialog>Cancel</button>
            <button type="submit" class="primary-button">Assign Room</button>
        </div>
    </form>
</dialog>
