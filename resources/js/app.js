const listingForm = document.querySelector('[data-listing-form]');

if (listingForm instanceof HTMLFormElement) {
    const photoCount = listingForm.querySelector('[data-photo-count]');
    const photoErrors = listingForm.querySelector('[data-photo-errors]');
    const photoSlots = [...listingForm.querySelectorAll('[data-photo-slot]')];
    const priceSection = listingForm.querySelector('[data-price-section]');
    const priceInput = listingForm.querySelector('[data-price-input]');
    const sharingPrice = listingForm.querySelector('[data-sharing-price]');
    const durationSection = listingForm.querySelector('[data-duration-section]');
    const durationLabel = listingForm.querySelector('[data-duration-label]');
    const durationInput = listingForm.querySelector('[data-duration-input]');
    const photos = Array(photoSlots.length).fill(null);
    const previewUrls = new Map();
    let clientPhotoError = false;

    function renderPhotos(errorIndex = null) {
        photoSlots.forEach((slot, index) => {
            const file = photos[index];
            const existingPhoto = slot.querySelector('[data-existing-photo-id]');
            const addButton = slot.querySelector('[data-photo-add]');
            const preview = slot.querySelector('[data-photo-preview]');
            const image = slot.querySelector('[data-photo-image]');
            const previousPreview = previewUrls.get(slot);
            const hasPhoto = Boolean(file || existingPhoto);

            addButton.classList.toggle('hidden', hasPhoto);
            preview.classList.toggle('hidden', !hasPhoto);
            slot.classList.toggle('border-dashed', !hasPhoto);
            slot.classList.toggle('border-solid', hasPhoto);
            slot.classList.toggle('border-[#e34d43]', errorIndex === index);
            slot.classList.toggle('border-[#d8deeb]', errorIndex !== index);
            slot.classList.toggle('bg-[#fff7f6]', errorIndex === index);
            slot.classList.toggle('bg-white', errorIndex !== index);

            if (!file) {
                if (previousPreview) {
                    URL.revokeObjectURL(previousPreview.url);
                    previewUrls.delete(slot);
                }

                if (existingPhoto) {
                    image.src = image.dataset.persistedSrc;
                    image.alt = 'Existing item photo';
                } else {
                    image.removeAttribute('src');
                    image.alt = '';
                }

                return;
            }

            if (!previousPreview || previousPreview.file !== file) {
                if (previousPreview) {
                    URL.revokeObjectURL(previousPreview.url);
                }

                const url = URL.createObjectURL(file);
                previewUrls.set(slot, { file, url });
                image.src = url;
                image.alt = file.name;
            }
        });

        const totalPhotos = photoSlots.filter((slot, index) =>
            photos[index] || slot.querySelector('[data-existing-photo-id]'),
        ).length;

        photoCount.textContent = `${totalPhotos} of 5 photos. JPG or PNG, up to 5 MB each. The first photo is the cover.`;
    }

    function clearPhotoError() {
        clientPhotoError = false;
        photoErrors.replaceChildren();
        photoErrors.classList.add('hidden');
        photoCount.classList.remove('hidden');
        renderPhotos();
    }

    function showPhotoError(message, index = null) {
        clientPhotoError = true;
        photoErrors.replaceChildren();

        const messageElement = document.createElement('p');
        messageElement.className = 'flex items-center gap-1';

        const marker = document.createElement('span');
        marker.className = 'font-semibold';
        marker.textContent = '!';

        const text = document.createElement('span');
        text.textContent = message;

        messageElement.append(marker, text);
        photoErrors.append(messageElement);
        photoErrors.classList.remove('hidden');
        photoCount.classList.add('hidden');
        renderPhotos(index);
    }

    function setInputFile(input, file) {
        const transfer = new DataTransfer();

        if (file) {
            transfer.items.add(file);
        }

        input.files = transfer.files;
    }

    function photoValidationMessage(file) {
        const extensionIsAllowed = /\.(jpe?g|png)$/i.test(file.name);
        const mimeTypeIsAllowed = ['image/jpeg', 'image/png'].includes(file.type);

        if (!extensionIsAllowed || !mimeTypeIsAllowed) {
            return `${file.name} is not a JPG or PNG. Choose a JPG or PNG photo.`;
        }

        if (file.size > 5 * 1024 * 1024) {
            return `${file.name} is larger than 5 MB. Choose a smaller photo or resize it.`;
        }

        return null;
    }

    photoSlots.forEach((slot) => {
        const input = slot.querySelector('[data-photo-input]');
        const index = Number(slot.dataset.index);
        let previousFile = null;

        function openPhotoPicker() {
            previousFile = photos[index];
            input.value = '';
            input.click();
        }

        input.addEventListener('cancel', () => setInputFile(input, previousFile));
        slot.querySelector('[data-photo-add]').addEventListener('click', openPhotoPicker);
        slot.querySelector('[data-photo-replace]').addEventListener('click', (event) => {
            event.stopPropagation();
            openPhotoPicker();
        });
        slot.querySelector('[data-photo-remove]').addEventListener('click', (event) => {
            event.stopPropagation();
            photos[index] = null;
            input.value = '';
            slot.querySelector('[data-existing-photo-id]')?.remove();
            clearPhotoError();
        });

        input.addEventListener('change', () => {
            const [file] = input.files;
            previousFile = null;

            if (!file) {
                return;
            }

            const errorMessage = photoValidationMessage(file);

            if (errorMessage) {
                setInputFile(input, photos[index]);
                showPhotoError(errorMessage, index);

                return;
            }

            photos[index] = file;
            clearPhotoError();
        });
    });

    listingForm.addEventListener('submit', (event) => {
        if (clientPhotoError) {
            event.preventDefault();
        }
    });

    const listingTypeInputs = listingForm.querySelectorAll('[name="listing_type_id"]');

    function updatePriceField() {
        const selectedType = listingForm.querySelector('[name="listing_type_id"]:checked');
        const selectedTypeName = selectedType?.dataset.listingTypeName;
        const needsPrice = ['Lending', 'Renting'].includes(selectedTypeName);

        priceSection.classList.toggle('hidden', !needsPrice);
        priceInput.disabled = !needsPrice;
        sharingPrice.disabled = Boolean(needsPrice);

        const duration = selectedTypeName === 'Lending'
            ? selectedType?.dataset.maxLoanDays
            : selectedType?.dataset.minRentalDays;
        const hasDuration = Boolean(duration);

        durationSection.classList.toggle('hidden', !hasDuration);
        durationLabel.textContent = selectedTypeName === 'Lending'
            ? 'Maximum loan (days)'
            : 'Minimum rental (days)';
        durationInput.value = duration ?? '';
    }

    listingTypeInputs.forEach((input) => input.addEventListener('change', updatePriceField));
    updatePriceField();
}

const requestForm = document.querySelector('[data-request-form]');

if (requestForm instanceof HTMLFormElement) {
    const startDate = requestForm.querySelector('[data-start-date]');
    const endDate = requestForm.querySelector('[data-end-date]');
    const estimatedTotal = requestForm.querySelector('[data-estimated-total]');
    const estimateDetails = requestForm.querySelector('[data-estimate-details]');
    const pricePerDay = Number(requestForm.dataset.pricePerDay);
    const earliestDate = endDate.min;
    const currencyFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const dateFormatter = new Intl.DateTimeFormat('en-GB', {
        day: 'numeric',
        month: 'short',
        timeZone: 'UTC',
    });
    const dateWithYearFormatter = new Intl.DateTimeFormat('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    });

    function formatDate(value, formatter) {
        return formatter.format(new Date(`${value}T00:00:00Z`));
    }

    function updateRequestEstimate() {
        endDate.min = startDate.value && startDate.value > earliestDate
            ? startDate.value
            : earliestDate;

        if (!startDate.value || !endDate.value || endDate.value < startDate.value) {
            estimatedTotal.textContent = 'Rp 0';
            estimateDetails.textContent = 'Choose your dates to see the total.';

            return;
        }

        const start = new Date(`${startDate.value}T00:00:00Z`);
        const end = new Date(`${endDate.value}T00:00:00Z`);
        const days = Math.round((end - start) / 86400000) + 1;
        const total = days * pricePerDay;
        const periodLabel = `${formatDate(startDate.value, dateFormatter)} - ${formatDate(endDate.value, dateWithYearFormatter)}`;

        estimatedTotal.textContent = pricePerDay > 0
            ? `Rp ${currencyFormatter.format(total)}`
            : 'Free';
        estimateDetails.replaceChildren();

        const duration = document.createElement('span');
        duration.textContent = `${days} ${days === 1 ? 'day' : 'days'}${pricePerDay > 0 ? ` \u00d7 Rp ${currencyFormatter.format(pricePerDay)} / day` : ''}`;

        const period = document.createElement('span');
        period.className = 'block';
        period.textContent = periodLabel;

        estimateDetails.append(duration, period);
    }

    startDate.addEventListener('change', updateRequestEstimate);
    endDate.addEventListener('change', updateRequestEstimate);
    updateRequestEstimate();
}
