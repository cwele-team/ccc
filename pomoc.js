document.addEventListener('DOMContentLoaded', () => {
    const categorySelect = document.getElementById('categorySelect');
    const helpForm = document.getElementById('helpForm');

    // Function to fetch categories from pomoc.php
    const fetchCategories = async () => {
        try {
            const response = await fetch('pomoc.php', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            });
            if (!response.ok) {
                // Próba odczytania odpowiedzi tekstowej w przypadku błędu HTTP
                const errorText = await response.text();
                console.error(`HTTP error! status: ${response.status}, response: ${errorText}`);
                throw new Error(`HTTP error! status: ${response.status}, details: ${errorText}`);
            }
            const categories = await response.json();

            // Clear existing options
            categorySelect.innerHTML = '';

            // Add a default "select" option
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = 'Wybierz kategorię';
            defaultOption.disabled = true;
            defaultOption.selected = true;
            categorySelect.appendChild(defaultOption);

            // Populate select with fetched categories
            categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category;
                option.textContent = category;
                categorySelect.appendChild(option);
            });
        } catch (error) {
            console.error('Błąd podczas pobierania kategorii:', error);
            categorySelect.innerHTML = '<option value="">Nie udało się załadować kategorii</option>';
            categorySelect.disabled = true;
        }
    };

    // Fetch categories when the page loads
    fetchCategories();

    // Handle form submission
    helpForm.addEventListener('submit', async (event) => {
        event.preventDefault(); // Prevent default form submission

        const formData = new FormData(helpForm);

        // Logowanie danych wysyłanych w formularzu
        for (let [key, value] of formData.entries()) {
            console.log(`${key}: ${value}`);
        }

        try {
            const response = await fetch('pomoc.php', {
                method: 'POST',
                body: formData
            });

            // Zawsze próbuj odczytać odpowiedź jako JSON, nawet jeśli status nie jest OK
            const result = await response.json();
            console.log('Odpowiedź serwera:', result);

            if (response.ok && result.success) {
                alert(result.message);
                helpForm.reset(); // Clear the form
                categorySelect.value = ''; // Re-select the default option after reset
            } else {
                // Wyświetl szczegółowy komunikat błędu z serwera
                alert('Błąd: ' + (result.message || result.error || 'Nieznany błąd serwera.'));
            }
        } catch (error) {
            console.error('Błąd podczas wysyłania zgłoszenia:', error);
            alert('Wystąpił błąd podczas wysyłania zgłoszenia. Sprawdź konsolę, aby uzyskać więcej szczegółów.');
        }
    });

    // Initialize Lucide icons if they are not already initialized by app.js or shared.js
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});
