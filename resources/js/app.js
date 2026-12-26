import './echo';

document.addEventListener('DOMContentLoaded', () => {
    const userIdMeta = document.querySelector("meta[name='user-id']");

    if (userIdMeta) {
        const userId = userIdMeta.getAttribute('content');

        window.Echo.private(`chat.${userId}`)
            .listen('.new-chat-message', (e) => {
                console.log('Новое сообщение:', e);

                // Воспроизводим звук (предполагается, что файл есть в public/sounds/notification.mp3)
                // Вам нужно будет добавить этот аудиофайл в проект.
                try {
                    const audio = new Audio('/sounds/notification.mp3');
                    audio.play();
                } catch (error) {
                    console.error("Не удалось воспроизвести звук:", error);
                }

                // Показываем простое уведомление
                alert(`Новое сообщение: ${e.message}`);
            });

        console.log(`Прослушивание канала: chat.${userId}`);
    } else {
        console.log('Мета-тег с ID пользователя не найден. Прослушивание приватных сообщений неактивно.');
    }
});
