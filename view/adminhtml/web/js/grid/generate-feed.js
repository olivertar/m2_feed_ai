define([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'ko',
    'mage/translate',
    'uiComponent'
], function ($, modal, ko, $t, Component) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Orangecat_Feed/grid/generate-feed',
            initUrl: 'productfeed/feed/generateInit',
            processUrl: 'productfeed/feed/generateProcess',
            modalOptions: {
                type: 'popup',
                responsive: true,
                innerScroll: true,
                title: $t('Generate Feed'),
                buttons: []
            }
        },

        initObservable: function () {
            this._super()
                .observe([
                    'isVisible',
                    'progress',
                    'statusText',
                    'isProcessing',
                    'isCompleted',
                    'hasError',
                    'errorMessage',
                    'generatedLinks',
                    'estimatedTime'
                ]);

            this.isVisible(false);
            this.progress(0);
            this.statusText('');
            this.isProcessing(false);
            this.isCompleted(false);
            this.hasError(false);
            this.errorMessage('');
            this.generatedLinks([]);
            this.estimatedTime('');

            return this;
        },

        /**
         * Open modal and start generation
         */
        openModal: function () {
            this.isVisible(true);
            this.resetState();
            this.initGeneration();

            // Initialize modal widget if not already
            if (!this.modalWidget) {
                var self = this;
                this.modalWidget = $('#generate-feed-modal').modal(this.modalOptions);
                $('#generate-feed-modal').on('modalclosed', function () {
                    self.onClose();
                });
            }
            $('#generate-feed-modal').modal('openModal');
        },

        /**
         * Reset state
         */
        resetState: function () {
            this.progress(0);
            this.statusText($t('Initializing...'));
            this.isProcessing(true);
            this.isCompleted(false);
            this.hasError(false);
            this.errorMessage('');
            this.generatedLinks([]);
            this.estimatedTime('');
        },

        /**
         * Initialize generation
         */
        initGeneration: function () {
            var self = this;

            $.ajax({
                url: this.initUrl,
                type: 'POST',
                dataType: 'json',
                data: { form_key: window.FORM_KEY },
                success: function (response) {
                    if (response.success) {
                        self.estimatedTime(response.estimated_time);
                        self.processSteps(response.steps, 0, response.total_steps);
                    } else {
                        self.showError(response.message);
                    }
                },
                error: function () {
                    self.showError($t('Failed to initialize generation.'));
                }
            });
        },

        /**
         * Process steps recursively
         */
        processSteps: function (steps, index, total) {
            if (index >= total) {
                this.completeGeneration();
                return;
            }

            var step = steps[index];
            var self = this;

            this.statusText(step.label);
            this.progress(Math.round((index / total) * 100));

            $.ajax({
                url: this.processUrl,
                type: 'POST',
                dataType: 'json',
                data: {
                    form_key: window.FORM_KEY,
                    step: step
                },
                success: function (response) {
                    if (response.success) {
                        if (response.feed_url) {
                            var links = self.generatedLinks();
                            links.push(response.feed_url);
                            self.generatedLinks(links);
                        }
                        self.processSteps(steps, index + 1, total);
                    } else {
                        self.showError(response.message);
                    }
                },
                error: function () {
                    self.showError($t('Failed to process step: ') + step.label);
                }
            });
        },

        /**
         * Complete generation
         */
        completeGeneration: function () {
            this.progress(100);
            this.statusText($t('Generation Completed!'));
            this.isProcessing(false);
            this.isCompleted(true);
        },

        /**
         * Show error
         */
        showError: function (message) {
            this.isProcessing(false);
            this.hasError(true);
            this.errorMessage(message);
            this.statusText($t('Error'));
        },

        /**
         * Copy link to clipboard
         */
        copyLink: function (link) {
            var tempInput = document.createElement("input");
            tempInput.style = "position: absolute; left: -1000px; top: -1000px";
            tempInput.value = link;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand("copy");
            document.body.removeChild(tempInput);

            // Optional: Show a small "Copied!" tooltip or message
            alert($t('Link copied to clipboard!'));
        },

        /**
         * On modal close
         */
        onClose: function () {
            // Reload grid
            if (this.isCompleted()) {
                location.reload();
            }
        }
    });
});
