class LearningInterface {
    constructor() {
        this.currentLesson = null;
        this.videoPlayer = null;
        this.progressInterval = null;
        this.watchTime = 0;
        this.lastProgressUpdate = 0;
        this.isCompleted = false;

        this.init();
    }

    init() {
        const container = document.querySelector('.learning-interface');
        if (container) {
            this.currentLesson = container.dataset.currentLesson || null;
            this.nextLessonId = container.dataset.nextLesson || null;
            this.prevLessonId = container.dataset.prevLesson || null;
            this.courseId = container.dataset.courseId || null;
        }

        this.setupEventListeners();
        this.initializeVideoPlayer();
        this.loadLessonProgress();
        this.setupNavigation();
        this.setupSidebarTabs();
        this.setupFullscreen();
        this.setupSpeedControls();
    }

    setupEventListeners() {
        // Lesson navigation
        document.getElementById('prevLesson')?.addEventListener('click', () => this.navigateToLesson('prev'));
        document.getElementById('nextLesson')?.addEventListener('click', () => this.navigateToLesson('next'));

        // Video progress tracking
        const video = document.getElementById('lessonVideo');
        if (video) {
            video.addEventListener('timeupdate', () => this.trackVideoProgress());
            video.addEventListener('ended', () => this.onVideoEnded());
            video.addEventListener('play', () => this.onVideoPlay());
            video.addEventListener('pause', () => this.onVideoPause());
            video.addEventListener('error', (e) => {
                console.error('Video error:', e);
            });
        }

        // Progress update buttons
        document.getElementById('markComplete')?.addEventListener('click', () => this.markLessonComplete());
        document.getElementById('markIncomplete')?.addEventListener('click', () => this.markLessonIncomplete());

        // File download
        document.querySelectorAll('.download-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleFileDownload(e));
        });

        // Notes functionality
        document.getElementById('saveNote')?.addEventListener('click', () => this.saveNote());
        document.getElementById('clearNote')?.addEventListener('click', () => this.clearNote());

        // Bookmark functionality
        document.querySelectorAll('.bookmark-btn').forEach(btn => {
            btn.addEventListener('click', () => this.toggleBookmark());
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => this.handleKeyboardShortcuts(e));
    }

    initializeVideoPlayer() {
        const video = document.getElementById('lessonVideo');
        if (!video) {
            return;
        }

        this.videoPlayer = video;

        // Set up video controls
        this.setupVideoControls();

        // Load saved progress
        this.loadVideoProgress();
    }

    setupVideoControls() {
        // Custom video controls
        const videoContainer = document.querySelector('.enhanced-video-player') || 
                               document.querySelector('.external-video-container') || 
                               document.querySelector('.video-container');
        if (!videoContainer) {
            return;
        }

        // Create custom controls
        const controls = document.createElement('div');
        controls.className = 'custom-video-controls';
        controls.innerHTML = `
            <div class="controls-row">
                <div class="controls-left">
                    <button class="play-pause-btn" title="تشغيل / إيقاف">
                        <i class="fas fa-play"></i>
                    </button>
                    <button class="skip-btn skip-back-btn" title="تراجع 10 ثوانٍ">
                        <i class="fas fa-undo-alt"></i>
                    </button>
                    <button class="skip-btn skip-forward-btn" title="تقدم 10 ثوانٍ">
                        <i class="fas fa-redo-alt"></i>
                    </button>
                    <div class="time-display">
                        <span class="current-time">0:00</span>
                        <span>/</span>
                        <span class="total-time">0:00</span>
                    </div>
                </div>
                <div class="controls-center">
                    <div class="timeline-container">
                        <input type="range" class="timeline-slider" min="0" max="100" value="0" step="0.01">
                        <div class="timeline-progress" style="width: 0%"></div>
                    </div>
                </div>
                <div class="controls-right">
                    <div class="volume-control" style="display: flex; align-items: center; gap: 6px;">
                        <button class="mute-btn" title="كتم / إلغاء الكتم">
                            <i class="fas fa-volume-up"></i>
                        </button>
                        <input type="range" class="volume-slider" min="0" max="1" step="0.05" value="1">
                        <span class="volume-value" style="color: white; font-size: 0.8rem; font-weight: 600; min-width: 32px; text-align: left; display: inline-block; user-select: none;">100%</span>
                    </div>
                    <div class="settings-control">
                        <button class="settings-btn" title="الإعدادات">
                            <i class="fas fa-cog"></i>
                        </button>
                        <div class="settings-menu">
                            <!-- Main Screen -->
                            <div class="settings-panel settings-panel-main active">
                                <button class="settings-menu-item" data-action="open-volume">
                                    <span class="item-label"><i class="fas fa-volume-up"></i> درجة الصوت</span>
                                    <span class="item-value"><span class="current-volume-text">100%</span> <i class="fas fa-chevron-right"></i></span>
                                </button>
                                <button class="settings-menu-item" data-action="open-quality">
                                    <span class="item-label"><i class="fas fa-sliders-h"></i> الجودة</span>
                                    <span class="item-value"><span class="current-quality">Auto</span> <i class="fas fa-chevron-right"></i></span>
                                </button>
                                <button class="settings-menu-item" data-action="open-speed">
                                    <span class="item-label"><i class="fas fa-tachometer-alt"></i> سرعة التشغيل</span>
                                    <span class="item-value"><span class="current-speed">1x</span> <i class="fas fa-chevron-right"></i></span>
                                </button>
                            </div>
                            
                            <!-- Volume Screen -->
                            <div class="settings-panel settings-panel-volume">
                                <div class="settings-panel-header">
                                    <button class="settings-back-btn"><i class="fas fa-chevron-left"></i> العودة</button>
                                    <span class="settings-panel-title">درجة الصوت</span>
                                </div>
                                <div class="settings-panel-content" style="padding: 16px 12px; display: flex; flex-direction: column; align-items: center; gap: 10px;">
                                    <span class="menu-volume-value" style="color: white; font-size: 1.05rem; font-weight: bold; user-select: none;">100%</span>
                                    <input type="range" class="menu-volume-slider" min="0" max="1" step="0.05" value="1" style="width: 100%; height: 4px; background: rgba(255,255,255,0.25); border-radius: 2px; cursor: pointer; outline: none; -webkit-appearance: none; appearance: none;">
                                </div>
                            </div>
                            
                            <!-- Quality Screen -->
                            <div class="settings-panel settings-panel-quality">
                                <div class="settings-panel-header">
                                    <button class="settings-back-btn"><i class="fas fa-chevron-left"></i> العودة</button>
                                    <span class="settings-panel-title">الجودة</span>
                                </div>
                                <div class="settings-panel-content">
                                    <button class="quality-item" data-quality="Auto">Auto</button>
                                    <button class="quality-item" data-quality="1080p">1080p</button>
                                    <button class="quality-item" data-quality="720p">720p</button>
                                    <button class="quality-item" data-quality="480p">480p</button>
                                    <button class="quality-item" data-quality="360p">360p</button>
                                    <button class="quality-item" data-quality="240p">240p</button>
                                </div>
                            </div>
                            
                            <!-- Speed Screen -->
                            <div class="settings-panel settings-panel-speed">
                                <div class="settings-panel-header">
                                    <button class="settings-back-btn"><i class="fas fa-chevron-left"></i> العودة</button>
                                    <span class="settings-panel-title">سرعة التشغيل</span>
                                </div>
                                <div class="settings-panel-content">
                                    <button class="speed-item" data-speed="0.5">0.5x</button>
                                    <button class="speed-item" data-speed="0.75">0.75x</button>
                                    <button class="speed-item" data-speed="1">1x</button>
                                    <button class="speed-item" data-speed="1.25">1.25x</button>
                                    <button class="speed-item" data-speed="1.5">1.5x</button>
                                    <button class="speed-item" data-speed="2">2x</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button class="fullscreen-btn" title="ملء الشاشة">
                        <i class="fas fa-expand"></i>
                    </button>
                </div>
            </div>
        `;

        videoContainer.appendChild(controls);
        this.setupCustomControls(controls, videoContainer);
    }

    setupCustomControls(controls, videoContainer) {
        const video = this.videoPlayer;
        if (!video) return;

        // Force disable native browser controls to prevent overlapping
        video.controls = false;
        video.removeAttribute('controls');

        const playPauseBtn = controls.querySelector('.play-pause-btn');
        const timelineSlider = controls.querySelector('.timeline-slider');
        const timelineProgress = controls.querySelector('.timeline-progress');
        const currentTimeSpan = controls.querySelector('.current-time');
        const totalTimeSpan = controls.querySelector('.total-time');
        const muteBtn = controls.querySelector('.mute-btn');
        const volumeSlider = controls.querySelector('.volume-slider');
        const fullscreenBtn = controls.querySelector('.fullscreen-btn');

        // Play/Pause
        playPauseBtn.addEventListener('click', () => {
            if (video.paused) {
                video.play();
            } else {
                video.pause();
            }
        });

        // Skip buttons
        const skipBackBtn = controls.querySelector('.skip-back-btn');
        if (skipBackBtn) {
            skipBackBtn.addEventListener('click', () => {
                video.currentTime = Math.max(0, video.currentTime - 10);
            });
        }

        const skipForwardBtn = controls.querySelector('.skip-forward-btn');
        if (skipForwardBtn) {
            skipForwardBtn.addEventListener('click', () => {
                if (video.duration && isFinite(video.duration)) {
                    video.currentTime = Math.min(video.duration, video.currentTime + 10);
                }
            });
        }

        // Settings Menu & Panels Setup
        const settingsControl = controls.querySelector('.settings-control');
        const settingsBtn = controls.querySelector('.settings-btn');
        const mainPanel = controls.querySelector('.settings-panel-main');
        const volumePanel = controls.querySelector('.settings-panel-volume');
        const qualityPanel = controls.querySelector('.settings-panel-quality');
        const speedPanel = controls.querySelector('.settings-panel-speed');

        const openPanel = (panelToOpen) => {
            controls.querySelectorAll('.settings-panel').forEach(panel => {
                panel.classList.remove('active');
            });
            if (panelToOpen) {
                panelToOpen.classList.add('active');
            }
        };

        if (settingsBtn && settingsControl) {
            settingsBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                settingsControl.classList.toggle('open');
                // Always reset to main panel when opening
                openPanel(mainPanel);
            });
        }

        // Main Panel Options navigation
        const openVolumeBtn = controls.querySelector('[data-action="open-volume"]');
        if (openVolumeBtn) {
            openVolumeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                openPanel(volumePanel);
            });
        }

        const openQualityBtn = controls.querySelector('[data-action="open-quality"]');
        if (openQualityBtn) {
            openQualityBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                openPanel(qualityPanel);
            });
        }

        const openSpeedBtn = controls.querySelector('[data-action="open-speed"]');
        if (openSpeedBtn) {
            openSpeedBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                openPanel(speedPanel);
            });
        }

        // Back buttons inside sub-panels
        controls.querySelectorAll('.settings-back-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                openPanel(mainPanel);
            });
        });

        // Quality selection logic
        const savedQuality = localStorage.getItem('video_quality') || 'Auto';
        const currentQualitySpan = controls.querySelector('.current-quality');
        if (currentQualitySpan) {
            currentQualitySpan.textContent = savedQuality;
        }

        const qualityItems = controls.querySelectorAll('.quality-item');
        qualityItems.forEach(item => {
            if (item.dataset.quality === savedQuality) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }

            item.addEventListener('click', (e) => {
                e.stopPropagation();
                const selectedQuality = item.dataset.quality;
                const activeQuality = localStorage.getItem('video_quality') || 'Auto';

                if (selectedQuality === activeQuality) {
                    if (settingsControl) settingsControl.classList.remove('open');
                    return;
                }

                if (settingsControl) settingsControl.classList.remove('open');
                qualityItems.forEach(qi => qi.classList.remove('active'));
                item.classList.add('active');

                this.simulateQualityChange(selectedQuality);
            });
        });

        // Playback speed selection logic
        const currentSpeedSpan = controls.querySelector('.current-speed');
        const speedItems = controls.querySelectorAll('.speed-item');
        const externalSpeedBtn = document.querySelector('.speed-btn');

        const updateSpeedUI = () => {
            const currentSpeed = video.playbackRate;
            const speedText = currentSpeed === 1 ? '1x' : currentSpeed + 'x';
            
            if (currentSpeedSpan) {
                currentSpeedSpan.textContent = speedText;
            }

            if (externalSpeedBtn) {
                externalSpeedBtn.innerHTML = `<i class="fas fa-tachometer-alt"></i> ${speedText}`;
            }

            speedItems.forEach(item => {
                const itemSpeed = parseFloat(item.dataset.speed);
                if (itemSpeed === currentSpeed) {
                    item.classList.add('active');
                } else {
                    item.classList.remove('active');
                }
            });

            localStorage.setItem('video_speed', currentSpeed.toString());
        };

        // Listen for native ratechange event to synchronize all playback speed states
        video.addEventListener('ratechange', updateSpeedUI);

        speedItems.forEach(item => {
            item.addEventListener('click', (e) => {
                e.stopPropagation();
                const selectedSpeed = parseFloat(item.dataset.speed);
                video.playbackRate = selectedSpeed;
                if (settingsControl) settingsControl.classList.remove('open');
            });
        });

        // Initialize speed from localStorage or default to 1.0
        const savedSpeed = parseFloat(localStorage.getItem('video_speed') || '1');
        video.playbackRate = savedSpeed;
        updateSpeedUI();

        // Close settings menu when clicking anywhere else on document
        document.addEventListener('click', () => {
            if (settingsControl) {
                settingsControl.classList.remove('open');
            }
        });

        // Timeline Scrubbing/Dragging
        let isScrubbing = false;
        let wasPlayingBeforeScrub = false;

        const updateVideoTime = () => {
            const val = parseFloat(timelineSlider.value);
            timelineProgress.style.width = val + '%';
            if (video.duration && isFinite(video.duration)) {
                video.currentTime = (val / 100) * video.duration;
                currentTimeSpan.textContent = this.formatTime(video.currentTime);
            }
        };

        timelineSlider.addEventListener('input', () => {
            const val = parseFloat(timelineSlider.value);
            timelineProgress.style.width = val + '%';
            if (video.duration && isFinite(video.duration)) {
                video.currentTime = (val / 100) * video.duration;
                currentTimeSpan.textContent = this.formatTime(video.currentTime);
            }
        });

        timelineSlider.addEventListener('change', () => {
            updateVideoTime();
        });

        timelineSlider.addEventListener('mousedown', () => {
            isScrubbing = true;
            wasPlayingBeforeScrub = !video.paused;
            video.pause();
        });

        timelineSlider.addEventListener('mouseup', () => {
            if (isScrubbing) {
                isScrubbing = false;
                updateVideoTime();
                if (wasPlayingBeforeScrub) {
                    video.play().catch(err => console.warn('Could not resume playback:', err));
                }
            }
        });

        // Touch events (for mobile dragging)
        timelineSlider.addEventListener('touchstart', () => {
            isScrubbing = true;
            wasPlayingBeforeScrub = !video.paused;
            video.pause();
        });

        timelineSlider.addEventListener('touchend', () => {
            if (isScrubbing) {
                isScrubbing = false;
                updateVideoTime();
                if (wasPlayingBeforeScrub) {
                    video.play().catch(err => console.warn('Could not resume playback:', err));
                }
            }
        });

        // Volume
        const volumeValueSpan = controls.querySelector('.volume-value');
        const menuVolumeSlider = controls.querySelector('.menu-volume-slider');
        const menuVolumeValueSpan = controls.querySelector('.menu-volume-value');
        const currentVolumeTextSpan = controls.querySelector('.current-volume-text');
        
        const updateVolumeUI = () => {
            const currentVolume = video.muted ? 0 : video.volume;
            volumeSlider.value = currentVolume;
            if (menuVolumeSlider) {
                menuVolumeSlider.value = currentVolume;
            }
            
            // Color the volume slider tracks using a gradient fill (modern premium style)
            const percent = currentVolume * 100;
            volumeSlider.style.background = `linear-gradient(to right, #6366f1 0%, #6366f1 ${percent}%, rgba(255, 255, 255, 0.25) ${percent}%, rgba(255, 255, 255, 0.25) 100%)`;
            if (menuVolumeSlider) {
                menuVolumeSlider.style.background = `linear-gradient(to right, #6366f1 0%, #6366f1 ${percent}%, rgba(255, 255, 255, 0.25) ${percent}%, rgba(255, 255, 255, 0.25) 100%)`;
            }
            
            // Update the percentage texts
            if (volumeValueSpan) {
                volumeValueSpan.textContent = Math.round(percent) + '%';
            }
            if (menuVolumeValueSpan) {
                menuVolumeValueSpan.textContent = Math.round(percent) + '%';
            }
            if (currentVolumeTextSpan) {
                currentVolumeTextSpan.textContent = Math.round(percent) + '%';
            }
            
            // Update icon dynamically
            if (currentVolume === 0) {
                muteBtn.innerHTML = '<i class="fas fa-volume-mute"></i>';
            } else if (currentVolume < 0.5) {
                muteBtn.innerHTML = '<i class="fas fa-volume-down"></i>';
            } else {
                muteBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
            }
        };

        // Listen for native volumechange to keep controls synchronized
        video.addEventListener('volumechange', updateVolumeUI);

        volumeSlider.addEventListener('input', (e) => {
            const val = parseFloat(e.target.value);
            video.volume = val;
            video.muted = (val === 0);
        });

        if (menuVolumeSlider) {
            menuVolumeSlider.addEventListener('input', (e) => {
                const val = parseFloat(e.target.value);
                video.volume = val;
                video.muted = (val === 0);
            });
        }

        muteBtn.addEventListener('click', () => {
            video.muted = !video.muted;
        });

        // Initialize Volume UI
        updateVolumeUI();

        // Fullscreen
        fullscreenBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.toggleFullscreen();
        });

        // Update controls on video progress
        video.addEventListener('timeupdate', () => {
            if (!isScrubbing && video.duration && isFinite(video.duration) && video.duration > 0) {
                const percent = (video.currentTime / video.duration) * 100;
                timelineSlider.value = percent;
                timelineProgress.style.width = percent + '%';
            }
            if (!isScrubbing) {
                currentTimeSpan.textContent = this.formatTime(video.currentTime || 0);
            }
        });

        video.addEventListener('loadedmetadata', () => {
            if (video.duration && isFinite(video.duration)) {
                totalTimeSpan.textContent = this.formatTime(video.duration);
            }
        });

        video.addEventListener('play', () => {
            playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
        });

        video.addEventListener('pause', () => {
            playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
        });
    }

    trackVideoProgress() {
        if (!this.videoPlayer) return;

        const currentTime = Math.floor(this.videoPlayer.currentTime || 0);

        // Update watch time every 5 seconds
        if (currentTime - this.lastProgressUpdate >= 5) {
            this.watchTime = currentTime;
            this.lastProgressUpdate = currentTime;
            this.updateProgress();
        }

        // Auto-mark as complete when 90% watched
        if (!this.isCompleted && this.videoPlayer.duration && isFinite(this.videoPlayer.duration) && this.videoPlayer.duration > 0) {
            const progressPercent = (currentTime / this.videoPlayer.duration) * 100;
            if (progressPercent >= 90) {
                this.markLessonComplete();
            }
        }

        // Update progress bar
        this.updateVideoProgressBar(currentTime);
    }

    updateVideoProgressBar(currentTime) {
        const progressBar = document.querySelector('.video-progress-bar');
        if (progressBar && this.videoPlayer.duration && isFinite(this.videoPlayer.duration) && this.videoPlayer.duration > 0) {
            const progressPercent = (currentTime / this.videoPlayer.duration) * 100;
            progressBar.style.width = progressPercent + '%';
        }
    }

    onVideoEnded() {
        this.markLessonComplete();
    }

    onVideoPlay() {
        this.startProgressTracking();
    }

    onVideoPause() {
        this.stopProgressTracking();
    }

    startProgressTracking() {
        this.progressInterval = setInterval(() => {
            this.updateProgress();
        }, 30000); // Update every 30 seconds
    }

    stopProgressTracking() {
        if (this.progressInterval) {
            clearInterval(this.progressInterval);
            this.progressInterval = null;
        }
    }

    async updateProgress() {
        if (!this.currentLesson) return;

        try {
            const response = await fetch(`/student/lessons/${this.currentLesson}/progress`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    is_completed: this.isCompleted,
                    watch_time: this.watchTime
                })
            });

            const data = await response.json();

            if (data.success) {
                this.updateProgressUI(data.course_progress);
            }
        } catch (error) {
            console.error('Error updating progress:', error);
        }
    }

    async loadLessonProgress() {
        if (!this.currentLesson) return;

        try {
            const response = await fetch(`/student/lessons/${this.currentLesson}/progress`);
            const data = await response.json();

            if (data.progress) {
                this.isCompleted = data.progress.is_completed;
                this.watchTime = data.progress.watch_time;
                this.updateProgressUI();
                this.loadVideoProgress();
            }
        } catch (error) {
            console.error('Error loading progress:', error);
        }
    }

    loadVideoProgress() {
        if (!this.videoPlayer || !this.watchTime || this.watchTime <= 0) return;

        const setTime = () => {
            if (!this.videoPlayer || isNaN(this.videoPlayer.duration) || !isFinite(this.videoPlayer.duration)) {
                return;
            }

            const maxTime = Math.max(0, this.videoPlayer.duration - 10);
            const resumeTime = Math.min(this.watchTime, maxTime);

            if (isFinite(resumeTime) && resumeTime >= 0 && !isNaN(resumeTime)) {
                try {
                    this.videoPlayer.currentTime = resumeTime;
                } catch (e) {
                    console.warn('Could not set currentTime:', e);
                }
            }
        };

        if (isNaN(this.videoPlayer.duration) || !isFinite(this.videoPlayer.duration) || this.videoPlayer.readyState < 1) {
            this.videoPlayer.addEventListener('loadedmetadata', setTime, { once: true });
        } else {
            setTime();
        }
    }

    async markLessonComplete() {
        if (this.isCompleted) return;
        this.isCompleted = true;

        try {
            const response = await fetch(`/student/lessons/${this.currentLesson}/complete`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    watch_time: this.watchTime
                })
            });

            const data = await response.json();

            if (data.success) {
                this.updateProgressUI(data.course_progress);
                this.updateLessonUI();
                this.showCompletionMessage();

                // Check if course is completed
                if (data.is_course_completed) {
                    this.showCourseCompletionMessage();
                } else if (data.next_lesson) {
                    // Show next lesson prompt
                    this.showNextLessonPrompt(data.next_lesson);
                }
            }
        } catch (error) {
            console.error('Error completing lesson:', error);
            // Fallback to old method
            await this.updateProgress();
            this.updateLessonUI();
            this.showCompletionMessage();
        }
    }

    async markLessonIncomplete() {
        this.isCompleted = false;
        await this.updateProgress();
        this.updateLessonUI();
    }

    updateProgressUI(courseProgress = null) {
        // Update lesson completion status in sidebar
        const lessonItem = document.querySelector(`[data-lesson-id="${this.currentLesson}"]`);
        if (lessonItem) {
            const playBtn = lessonItem.querySelector('.lesson-play-btn');
            if (this.isCompleted) {
                lessonItem.classList.add('completed');
                lessonItem.classList.remove('in-progress');
                if (playBtn) playBtn.innerHTML = '<i class="fas fa-check-circle text-success fs-5"></i>';
            } else {
                lessonItem.classList.remove('completed');
                lessonItem.classList.add('in-progress');
                if (playBtn) playBtn.innerHTML = '<i class="fas fa-play-circle fs-5"></i>';
            }
        }

        // Update overall course progress percentage bar
        if (courseProgress !== null) {
            const progressBar = document.querySelector('.progress-fill');
            const progressText = document.querySelector('.progress-percentage');

            if (progressBar) progressBar.style.width = courseProgress + '%';
            if (progressText) progressText.textContent = Math.round(courseProgress) + '%';
        }

        // Update section progress badges and progress bars first
        this.updateSectionProgressUI();

        // Recalculate completed lessons count from DOM
        const completedCountEl = document.querySelector('.completed-lessons');
        if (completedCountEl) {
            // Count all completed lessons directly across the curriculum (supports both tree folder nodes and sections)
            const completedLessons = document.querySelectorAll('.lesson-item.completed');
            const totalCompleted = completedLessons.length;
            completedCountEl.textContent = totalCompleted;

            // Recalculate overall progress bar percentage dynamically if courseProgress was not explicitly passed
            if (courseProgress === null) {
                const totalLessonsEl = document.querySelector('.total-lessons');
                if (totalLessonsEl) {
                    const totalLessonsText = totalLessonsEl.textContent.replace(/[^0-9]/g, '');
                    const totalLessons = parseInt(totalLessonsText);
                    if (totalLessons > 0) {
                        const newPercent = Math.min(100, Math.round((totalCompleted / totalLessons) * 100));
                        const progressBar = document.querySelector('.progress-fill');
                        const progressText = document.querySelector('.progress-percentage');

                        if (progressBar) progressBar.style.width = newPercent + '%';
                        if (progressText) progressText.textContent = newPercent + '%';
                    }
                }
            }
        }
    }

    updateSectionProgressUI() {
        document.querySelectorAll('.section-item, .sidebar-folder-item').forEach(sectionItem => {
            const sectionLessons = sectionItem.querySelectorAll('.lesson-item');
            const totalLessons = sectionLessons.length;
            const completedLessons = sectionItem.querySelectorAll('.lesson-item.completed').length;
            
            const progressText = sectionItem.querySelector('.progress-text');
            if (progressText) {
                progressText.textContent = `${completedLessons}/${totalLessons}`;
            }
            
            const miniProgressFill = sectionItem.querySelector('.mini-progress-fill');
            if (miniProgressFill) {
                const percent = totalLessons > 0 ? (completedLessons / totalLessons) * 100 : 0;
                miniProgressFill.style.width = percent + '%';
            }
        });
    }

    updateLessonUI() {
        const completeBtn = document.getElementById('markComplete');
        const incompleteBtn = document.getElementById('markIncomplete');

        if (completeBtn && incompleteBtn) {
            if (this.isCompleted) {
                completeBtn.style.setProperty('display', 'none', 'important');
                incompleteBtn.style.setProperty('display', 'inline-flex', 'important');
            } else {
                completeBtn.style.setProperty('display', 'inline-flex', 'important');
                incompleteBtn.style.setProperty('display', 'none', 'important');
            }
        }

        // Dynamically update the status badge and text if they exist
        const badge = document.getElementById('lessonStatusBadge');
        const badgeText = document.getElementById('lessonStatusText');
        if (badge && badgeText) {
            if (this.isCompleted) {
                badge.className = 'badge bg-success px-3 py-2 fs-6';
                const icon = badge.querySelector('i');
                if (icon) icon.className = 'fas fa-check-circle me-2';
                badgeText.textContent = 'تم إكمال الدرس';
            } else {
                badge.className = 'badge bg-warning px-3 py-2 fs-6';
                const icon = badge.querySelector('i');
                if (icon) icon.className = 'fas fa-play-circle me-2';
                badgeText.textContent = 'قيد التقدم';
            }
        }
    }

    showCompletionMessage() {
        const message = document.createElement('div');
        message.className = 'completion-message';
        message.innerHTML = `
            <div class="completion-content">
                <i class="fas fa-check-circle text-success"></i>
                <h4>تم إكمال الدرس بنجاح!</h4>
                <p>يمكنك الآن الانتقال إلى الدرس التالي</p>
                <button class="btn btn-primary" onclick="this.parentElement.parentElement.remove()">
                    متابعة
                </button>
            </div>
        `;

        document.body.appendChild(message);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (message.parentElement) {
                message.remove();
            }
        }, 5000);
    }

    showCourseCompletionMessage() {
        const message = document.createElement('div');
        message.className = 'course-completion-message';
        message.innerHTML = `
            <div class="completion-content">
                <i class="fas fa-trophy text-warning"></i>
                <h4>مبروك! لقد أكملت الكورس!</h4>
                <p>أحسنت! لقد أكملت جميع دروس هذا الكورس بنجاح.</p>
                <div class="completion-actions">
                    <button class="btn btn-primary" onclick="window.location.href='/student/dashboard'">
                        العودة للوحة التحكم
                    </button>
                    <button class="btn btn-secondary" onclick="window.location.href='/student/enrolled-courses'">
                        عرض الكورسات المسجلة
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(message);
    }

    showNextLessonPrompt(nextLesson) {
        const message = document.createElement('div');
        message.className = 'next-lesson-prompt';
        message.innerHTML = `
            <div class="prompt-content">
                <i class="fas fa-arrow-right text-primary"></i>
                <h4>الدرس التالي جاهز!</h4>
                <p>${nextLesson.title}</p>
                <div class="prompt-actions">
                    <button class="btn btn-primary" onclick="window.location.href='${nextLesson.url}'">
                        الانتقال للدرس التالي
                    </button>
                    <button class="btn btn-secondary" onclick="this.parentElement.parentElement.parentElement.remove()">
                        البقاء في هذا الدرس
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(message);

        // Auto-remove after 10 seconds
        setTimeout(() => {
            if (message.parentElement) {
                message.remove();
            }
        }, 10000);
    }

    navigateToLesson(direction) {
        const currentUrl = new URL(window.location);
        const lessonParam = direction === 'next' ? this.nextLessonId : this.prevLessonId;

        if (lessonParam) {
            currentUrl.searchParams.set('lesson', lessonParam);
            window.location.href = currentUrl.toString();
        }
    }

    setupNavigation() {
        // Enable/disable navigation buttons
        const prevBtn = document.getElementById('prevLesson');
        const nextBtn = document.getElementById('nextLesson');

        if (prevBtn) {
            prevBtn.disabled = !this.prevLessonId;
        }

        if (nextBtn) {
            nextBtn.disabled = !this.nextLessonId;
        }
    }

    setupSidebarTabs() {
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const tabName = btn.dataset.tab;

                // Update active tab button
                tabBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                // Show corresponding content
                tabContents.forEach(content => {
                    content.style.display = content.dataset.tab === tabName ? 'block' : 'none';
                });
            });
        });
    }

    setupFullscreen() {
        const fullscreenBtns = document.querySelectorAll('.fullscreen-btn');
        fullscreenBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.toggleFullscreen();
            });
        });
    }

    toggleFullscreen() {
        const target = document.querySelector('.enhanced-video-player') ||
                       document.querySelector('.external-video-container') ||
                       document.querySelector('.video-container') ||
                       document.querySelector('.content-section') ||
                       document.getElementById('lessonVideo');

        if (!target) return;

        const isFullscreen = document.fullscreenElement || 
                             document.webkitFullscreenElement || 
                             document.mozFullScreenElement || 
                             document.msFullscreenElement;

        if (isFullscreen) {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            } else if (document.mozCancelFullScreen) {
                document.mozCancelFullScreen();
            } else if (document.msExitFullscreen) {
                document.msExitFullscreen();
            }
        } else {
            if (target.requestFullscreen) {
                target.requestFullscreen();
            } else if (target.webkitRequestFullscreen) {
                target.webkitRequestFullscreen();
            } else if (target.mozRequestFullScreen) {
                target.mozRequestFullScreen();
            } else if (target.msRequestFullscreen) {
                target.msRequestFullscreen();
            } else {
                const video = target.querySelector('video') || document.getElementById('lessonVideo');
                if (video && video.webkitEnterFullscreen) {
                    video.webkitEnterFullscreen();
                }
            }
        }
    }

    setupSpeedControls() {
        const speedBtn = document.querySelector('.speed-btn');
        if (!speedBtn || !this.videoPlayer) return;

        const speeds = [0.5, 0.75, 1, 1.25, 1.5, 2];
        let currentSpeedIndex = 2; // Default 1x

        speedBtn.addEventListener('click', () => {
            currentSpeedIndex = (currentSpeedIndex + 1) % speeds.length;
            const newSpeed = speeds[currentSpeedIndex];

            this.videoPlayer.playbackRate = newSpeed;
            speedBtn.innerHTML = `<i class="fas fa-tachometer-alt"></i> ${newSpeed}x`;
        });
    }

    async handleFileDownload(e) {
        e.preventDefault();

        const lessonId = e.target.dataset.lessonId;
        if (!lessonId) return;

        try {
            window.open(`/student/lessons/${lessonId}/download`, '_blank');
        } catch (error) {
            console.error('Error downloading file:', error);
            this.showError('حدث خطأ أثناء تحميل الملف');
        }
    }

    async saveNote() {
        const noteText = document.getElementById('lessonNote').value;
        const lessonId = this.currentLesson;

        if (!noteText.trim()) return;

        try {
            // Save note to localStorage for now (can be extended to save to database)
            const notes = JSON.parse(localStorage.getItem('lessonNotes') || '{}');
            notes[lessonId] = {
                text: noteText,
                timestamp: new Date().toISOString()
            };
            localStorage.setItem('lessonNotes', JSON.stringify(notes));

            this.showSuccess('تم حفظ الملاحظة بنجاح');
        } catch (error) {
            console.error('Error saving note:', error);
            this.showError('حدث خطأ أثناء حفظ الملاحظة');
        }
    }

    clearNote() {
        document.getElementById('lessonNote').value = '';
        this.showSuccess('تم مسح الملاحظة');
    }

    toggleBookmark() {
        const lessonId = this.currentLesson;
        const bookmarks = JSON.parse(localStorage.getItem('lessonBookmarks') || '[]');
        const bookmarkIndex = bookmarks.indexOf(lessonId);

        if (bookmarkIndex > -1) {
            bookmarks.splice(bookmarkIndex, 1);
            this.showSuccess('تم إزالة الإشارة المرجعية');
        } else {
            bookmarks.push(lessonId);
            this.showSuccess('تم إضافة الإشارة المرجعية');
        }

        localStorage.setItem('lessonBookmarks', JSON.stringify(bookmarks));
        this.updateBookmarkUI();
    }

    updateBookmarkUI() {
        const lessonId = this.currentLesson;
        const bookmarks = JSON.parse(localStorage.getItem('lessonBookmarks') || '[]');
        const isBookmarked = bookmarks.includes(lessonId);

        const bookmarkBtns = document.querySelectorAll('.bookmark-btn');
        bookmarkBtns.forEach(btn => {
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isBookmarked ? 'fas fa-bookmark text-primary' : 'fas fa-bookmark';
            }
        });
    }

    handleKeyboardShortcuts(e) {
        // Do not intercept shortcuts when typing in an input, textarea, or editable element
        const activeEl = document.activeElement;
        const target = e.target;
        const isInputField = (el) => el && (
            el.tagName === 'INPUT' || 
            el.tagName === 'TEXTAREA' || 
            el.tagName === 'SELECT' || 
            el.isContentEditable || 
            el.closest('input, textarea, select, [contenteditable="true"]')
        );

        if (isInputField(activeEl) || isInputField(target)) {
            return;
        }

        // Space bar to play/pause video
        if (e.code === 'Space' && this.videoPlayer) {
            e.preventDefault();
            if (this.videoPlayer.paused) {
                this.videoPlayer.play();
            } else {
                this.videoPlayer.pause();
            }
        }

        // Arrow keys for navigation
        if (e.code === 'ArrowLeft' && this.prevLessonId) {
            e.preventDefault();
            this.navigateToLesson('prev');
        }

        if (e.code === 'ArrowRight' && this.nextLessonId) {
            e.preventDefault();
            this.navigateToLesson('next');
        }

        // M key to mute/unmute
        if (e.code === 'KeyM' && this.videoPlayer) {
            e.preventDefault();
            this.videoPlayer.muted = !this.videoPlayer.muted;
        }

        // F key for fullscreen
        if (e.code === 'KeyF') {
            e.preventDefault();
            const contentSection = document.querySelector('.content-section');
            if (document.fullscreenElement) {
                document.exitFullscreen();
            } else {
                contentSection.requestFullscreen();
            }
        }
    }

    formatTime(seconds) {
        if (isNaN(seconds) || !isFinite(seconds) || seconds < 0) return '0:00';
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = Math.floor(seconds % 60);
        return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
    }

    showSuccess(message) {
        this.showNotification(message, 'success');
    }

    showError(message) {
        this.showNotification(message, 'error');
    }

    showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.classList.add('show');
        }, 100);

        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    simulateQualityChange(quality) {
        const video = this.videoPlayer;
        const spinner = document.getElementById('videoLoadingSpinner');
        
        if (!video) return;
        
        // 1. Show info toast notification
        this.showNotification(`جاري تغيير جودة الفيديو إلى ${quality}...`, 'info');
        
        // 2. Show loading spinner
        if (spinner) {
            spinner.style.display = 'flex';
        }
        
        // 3. Pause video playback (track if it was playing)
        const wasPlaying = !video.paused;
        if (wasPlaying) {
            video.pause();
        }
        
        // 4. Wait for 1.2 seconds (buffer simulation)
        setTimeout(() => {
            // 5. Persist the chosen quality in localStorage
            localStorage.setItem('video_quality', quality);
            
            // 6. Update current quality label in controls
            const currentQualitySpan = document.querySelector('.current-quality');
            if (currentQualitySpan) {
                currentQualitySpan.textContent = quality;
            }
            
            // 7. Hide loading spinner
            if (spinner) {
                spinner.style.display = 'none';
            }
            
            // 8. Show success toast notification
            this.showSuccess(`تم تغيير جودة الفيديو إلى ${quality} بنجاح`);
            
            // 9. Resume playback if it was playing before
            if (wasPlaying) {
                video.play().catch(err => console.warn('Could not resume playback:', err));
            }
        }, 1200);
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.learningInterface = new LearningInterface();
});

// Export for global access
window.LearningInterface = LearningInterface;
