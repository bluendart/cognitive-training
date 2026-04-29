// Код для сохранения картинки в /uploads

if (field.type === 'image') {
    input = document.createElement('input');
    input.type = 'file';
    input.name = `content_file[${key}]`;
    input.accept = 'image/*';
    // Добавим скрытое поле для хранения текущего пути
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = `content[${key}]`;
    hidden.value = currentContent[key] || '';
    div.appendChild(hidden);
    div.appendChild(input);
    // Покажем превью, если есть
    if (currentContent[key]) {
        const img = document.createElement('img');
        img.src = currentContent[key];
        img.style.maxWidth = '200px';
        img.style.marginTop = '10px';
        div.appendChild(img);
    }
}