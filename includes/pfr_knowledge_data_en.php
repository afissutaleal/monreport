<?php
// includes/pfr_knowledge_data_en.php
// English translation of the PFR (Radio Frequency Controller) Knowledge Bank

function getPfrKnowledgeCategoriesEn(): array {
    return [
        'all' => ['label' => 'All Materials', 'icon' => 'fa-layer-group', 'color' => '#0f6858'],
        'regulasi_nasional' => ['label' => 'National Regulations', 'icon' => 'fa-scale-balanced', 'color' => '#2563eb'],
        'itu_wrc' => ['label' => 'ITU & WRC', 'icon' => 'fa-globe', 'color' => '#7c3aed'],
        'spektrum' => ['label' => 'Spectrum & Propagation', 'icon' => 'fa-wave-square', 'color' => '#059669'],
        'teknologi' => ['label' => 'Technology & Infrastructure', 'icon' => 'fa-tower-cell', 'color' => '#ea580c'],
        'lapangan' => ['label' => 'PFR Field Engineering', 'icon' => 'fa-location-crosshairs', 'color' => '#dc2626'],
    ];
}

function getPfrKnowledgeItemsEn(): array {
    return [
        [
            'id' => 'spektrum-dasar',
            'cat' => 'spektrum',
            'category' => 'Spectrum & Propagation',
            'icon' => 'fa-wave-square',
            'badge' => '3 kHz – 3000 GHz',
            'title' => 'Radio Frequency Spectrum as a Limited Natural Resource',
            'summary' => 'The arrangement of electromagnetic wave frequency bands below 3000 GHz propagating in free space without physical guides and managed by the state.',
            'relevance' => 'PFR officers are tasked with supervising, measuring, and enforcing spectrum usage so it remains interference-free and compliant.',
            'reference' => 'Law No. 36/1999 jo. Job Creation Law; Gov. Reg. No. 46/2021',
            'details' => [
                'The radio frequency spectrum consists of electromagnetic waves spanning 3 kHz to 3000 GHz used for various radiocommunication services.',
                'Unlike cables or fiber optics, spectrum is a finite natural resource that knows no administrative borders, requiring strict regulation to prevent harmful interference.',
                'Major ITU band divisions include VLF (3–30 kHz), LF (30–300 kHz), MF (300–3000 kHz), HF (3–30 MHz), VHF (30–300 MHz), UHF (300–3000 MHz), SHF (3–30 GHz), and EHF (30–300 GHz).'
            ],
            'key_points' => [
                'Spectrum is controlled by the state and requires a license (ISR/IPFR) except for class-licensed bands.',
                'Higher frequencies offer larger bandwidth capacity but shorter range and higher attenuation.',
                'Cross-border coordination is essential for border regions such as Kalimantan.'
            ]
        ],
        [
            'id' => 'wrc-itu',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-globe',
            'badge' => 'ITU-R • Every 3–4 Years',
            'title' => 'WRC (World Radiocommunication Conference)',
            'summary' => 'A global conference held by the ITU every 3–4 years to review and revise the Radio Regulations governing global spectrum and satellite orbits.',
            'relevance' => 'WRC outcomes form the basis for updating the national Table of Frequency Allocations (TASFR) supervised by PFR.',
            'reference' => 'ITU Constitution & Convention; WRC-23 / Towards WRC-27',
            'details' => [
                'The World Radiocommunication Conference (WRC) is the highest forum of the ITU Radiocommunication Sector (ITU-R), attended by UN member states, regulators, operators, and industry.',
                'Each WRC addresses specific agenda items such as identifying new bands for IMT (5G/6G), non-GSO satellite allocations, maritime/aeronautical communications, and passive science/weather service protection.',
                'WRC decisions are codified into revisions of the Radio Regulations (RR), an international treaty binding on member states.'
            ],
            'key_points' => [
                'Convened every 3 to 4 years by ITU-R.',
                'Indonesia is in ITU Region 3 (Asia-Pacific) and actively advocates national interests through the Komdigi delegation.',
                'WRC allocation revisions are transposed into national regulations (PM TASFR).'
            ]
        ],
        [
            'id' => 'itu-regions',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-landmark',
            'badge' => 'ITU Region 1, 2 & 3',
            'title' => 'ITU Regions & Radio Regulations (RR)',
            'summary' => 'The ITU divides the world into 3 frequency allocation regions (Region 1, 2, and 3) governed by the international Radio Regulations treaty.',
            'relevance' => 'Cross-border interference coordination in Kalimantan (Indonesia–Malaysia) follows ITU Region 3 provisions.',
            'reference' => 'ITU Radio Regulations Article 5 (Table of Frequency Allocations)',
            'details' => [
                'Region 1 covers Europe, Africa, the Middle East, and parts of Northern Asia. Region 2 covers the Americas. Region 3 covers Asia-Pacific, including Indonesia.',
                'The Radio Regulations (RR) consist of Articles (1–59), Appendices, and Resolutions defining terminology, allocation tables, emission classes, satellite coordination, and harmful interference resolution.'
            ],
            'key_points' => [
                'Article 5 RR contains the International Table of Frequency Allocations and country-specific Footnotes.',
                'Article 15 RR governs procedures for reporting and resolving harmful interference between countries.',
                'Indonesia belongs to ITU Region 3.'
            ]
        ],
        [
            'id' => 'tasfr-nasional',
            'cat' => 'regulasi_nasional',
            'category' => 'National Regulations',
            'icon' => 'fa-table-cells',
            'badge' => 'National Allocation',
            'title' => 'TASFR (Indonesian Table of Radio Frequency Allocations)',
            'summary' => 'The official national frequency band allocation map from 8.3 kHz to 3000 GHz for various radiocommunication services in Indonesia.',
            'relevance' => 'TASFR is the primary legal reference for PFR officers to verify whether an emission operates within its designated band.',
            'reference' => 'Ministerial Regulation on Indonesian Radio Frequency Allocation Table (TASFR)',
            'details' => [
                'TASFR adopts the ITU Region 3 allocation table adapted to Indonesia’s national policies and strategic needs.',
                'Each band designates Primary and Secondary Services. Secondary services must not cause harmful interference to primary services and cannot claim protection from them.',
                'Indonesia Footnotes (INS) specify special national usage rules within Indonesian territory.'
            ],
            'key_points' => [
                'Primary Services are written in UPPERCASE in the allocation table; Secondary Services in Title Case.',
                'Operating outside TASFR allocations constitutes a spectrum regulation violation.',
                'Updated periodically following the latest WRC outcomes.'
            ]
        ],
        [
            'id' => 'isr-ipfr-class',
            'cat' => 'regulasi_nasional',
            'category' => 'National Regulations',
            'icon' => 'fa-file-shield',
            'badge' => 'ISR • IPFR • Class License',
            'title' => 'Spectrum Licensing Schemes: ISR, IPFR, and Class License',
            'summary' => 'Three main legal frameworks for spectrum usage in Indonesia based on station type, frequency band, and device characteristics.',
            'relevance' => 'During inspections and enforcement, PFR verifies station legality based on license type and technical parameters.',
            'reference' => 'Gov. Reg. No. 46/2021 on Post, Telecommunications, and Broadcasting',
            'details' => [
                'ISR (Radio Station License): License for each individual radio station on a specific channel (e.g., Microwave Link, FM Radio, TV, Maritime, Aviation, Conventional Radio). Subject to annual spectrum fees per station.',
                'IPFR (Radio Frequency Band License): Exclusive right to use a frequency band in a given area (e.g., 4G/5G cellular operators in 900, 1800, 2100, 2300 MHz).',
                'Class License: License-exempt spectrum usage for low-power devices (SRD, Wi-Fi, Bluetooth, RFID) provided devices are certified and comply with power and band limits.'
            ],
            'key_points' => [
                'ISR = per station/channel; IPFR = exclusive band; Class License = ISR-exempt with strict technical limits.',
                'ISR holders must maintain parameters matching license data (frequency, bandwidth, ERP/EIRP, coordinates).',
                'License violations may incur administrative sanctions up to equipment sealing.'
            ]
        ],
        [
            'id' => 'sertifikasi-alat',
            'cat' => 'regulasi_nasional',
            'category' => 'National Regulations',
            'icon' => 'fa-microchip',
            'badge' => 'Device Standards',
            'title' => 'Telecommunications Equipment & Device Certification',
            'summary' => 'Mandatory technical standard compliance and official certification labeling for every transmitting/telecom device circulating in Indonesia.',
            'relevance' => 'During APT enforcement operations, PFR inspects certification labels and tests device emissions to prevent spectrum interference.',
            'reference' => 'Gov. Reg. No. 46/2021; Ministerial Regulation on Telecom Device Certification',
            'details' => [
                'Every telecom device manufactured, assembled, or imported for trade or use in Indonesia must meet technical standards proven by an official certificate.',
                'Illegal/uncertified devices (such as illegal cellular repeaters/boosters, unrestricted handhelds, or homemade transmitters) often emit spurious signals disrupting BTS or aviation bands.',
                'Inspecting QR Codes / Certificate Numbers helps officers verify device certification authenticity in the field.'
            ],
            'key_points' => [
                'Illegal cellular signal boosters/repeaters are a leading cause of BTS uplink interference.',
                'Certification labels must be affixed to the device or its packaging.',
                'Enforcement targets both users and sellers/distributors of uncertified devices.'
            ]
        ],
        [
            'id' => 'bts-seluler',
            'cat' => 'teknologi',
            'category' => 'Technology & Infrastructure',
            'icon' => 'fa-tower-cell',
            'badge' => '2G / 4G LTE / 5G NR',
            'title' => 'BTS (Base Transceiver Station) & Cellular Networks',
            'summary' => 'Radio transceiver infrastructure connecting user mobile devices to the telecommunications operator’s core network.',
            'relevance' => 'PFR verifies BTS technical parameters, resolves cellular band interference, and conducts Quality of Service (QoS) testing.',
            'reference' => 'Indonesian Cellular Band Allocations (850, 900, 1800, 2100, 2300 MHz)',
            'details' => [
                'A BTS (or eNodeB in 4G LTE and gNodeB in 5G NR) comprises a baseband unit (BBU), remote radio unit (RRU), and directional sector antennas (typically 3 sectors per site).',
                'Duplexing modes include FDD (Frequency Division Duplex — separate uplink/downlink frequencies, e.g., 900/1800/2100 MHz) and TDD (Time Division Duplex — shared frequency with time slots, e.g., 2300 MHz).',
                'In 5G NR, Massive MIMO and Beamforming significantly boost capacity and spectral efficiency.'
            ],
            'key_points' => [
                'Cellular operators hold IPFR for access bands and ISR for microwave backhaul links.',
                'BTS uplink interference (e.g., from illegal repeaters) degrades performance for all subscribers in that sector.',
                'Cellular QoS testing evaluates RSRP, SINR, throughput, and call/data setup success rates.'
            ]
        ],
        [
            'id' => 'microwave-link',
            'cat' => 'teknologi',
            'category' => 'Technology & Infrastructure',
            'icon' => 'fa-satellite-dish',
            'badge' => 'SHF • Point-to-Point',
            'title' => 'Microwave Link (Point-to-Point Transmission)',
            'summary' => 'High-capacity point-to-point radio communication in SHF/EHF bands (typically 6–38 GHz) used as BTS backhaul or private links.',
            'relevance' => 'PFR inspects TX/RX frequency compliance, polarization (V/H), transmit power, and parabolic dish diameters in the field.',
            'reference' => 'Point-to-Point Microwave Link Channeling; ITU-R F-Series',
            'details' => [
                'Microwave links connect two sites directly using high-gain directional parabolic antennas over an unobstructed Line of Sight (LoS) path.',
                'Each link uses paired TX and RX frequencies with specific duplex spacing. Field surveys must ensure first Fresnel zone clearance from buildings or trees.',
                'Above 10 GHz (e.g., 15, 18, 23, 38 GHz), rain attenuation is a critical factor in link budget planning.'
            ],
            'key_points' => [
                'Each transmitting hop/link requires a valid ISR.',
                'XPIC technology enables dual-stream transmission on the same frequency using orthogonal Vertical & Horizontal polarizations.',
                'E-Band (70/80 GHz) is increasingly deployed for multi-gigabit 5G backhaul.'
            ]
        ],
        [
            'id' => 'tv-digital-dvbt2',
            'cat' => 'teknologi',
            'category' => 'Technology & Infrastructure',
            'icon' => 'fa-tv',
            'badge' => 'UHF 478–694 MHz • DVB-T2',
            'title' => 'Digital TV (DVB-T2) & 700 MHz Digital Dividend',
            'summary' => 'Indonesia’s terrestrial digital TV broadcasting standard enabling UHF channel efficiency and freeing the 700 MHz band for broadband.',
            'relevance' => 'PFR monitors Digital TV MUX channels for interference and ensures the 700 MHz band is clear of analog TV transmissions.',
            'reference' => 'Job Creation Law (ASO); Indonesian DVB-T2 Standard',
            'details' => [
                'Unlike analog TV (1 × 8 MHz UHF channel for 1 program), DVB-T2 broadcasts 6 to 12 HD TV programs within a single multiplex (MUX) channel.',
                'Analog Switch Off (ASO) consolidated TV channels into 478–694 MHz (UHF Channels 22–48), freeing 694–806 MHz (700 MHz) as the Digital Dividend for 4G/5G mobile broadband.',
                'Single Frequency Networks (SFN) allow multiple transmitters in the same service area to operate on identical frequencies without mutual interference.'
            ],
            'key_points' => [
                'One UHF TV channel bandwidth in Indonesia is 8 MHz.',
                'The 700 MHz band offers superior indoor penetration and wide coverage for 4G/5G.',
                'PFR monitors SFN synchronization, MER, and out-of-band emissions of MUX transmitters.'
            ]
        ],
        [
            'id' => 'radio-fm',
            'cat' => 'teknologi',
            'category' => 'Technology & Infrastructure',
            'icon' => 'fa-radio',
            'badge' => '87.5 – 108 MHz',
            'title' => 'FM Radio Broadcasting & Adjacent Band Protection',
            'summary' => 'Audio broadcasting service in the 87.5–108 MHz VHF band with 200 kHz channel width and ±75 kHz maximum frequency deviation.',
            'relevance' => 'PFR routinely monitors occupancy, frequency deviation, ERP, and ensures no harmonics/spurious emissions interfere with aviation bands.',
            'reference' => 'FM Broadcast Frequency Masterplan; ITU-R BS.450',
            'details' => [
                'FM broadcast radio uses frequency modulation with standard channel spacing and ±75 kHz peak deviation (plus 19 kHz stereo pilot tone and 57 kHz RDS).',
                'Over-deviating FM transmitters or those lacking proper output bandpass filters can generate spurious emissions into the 108–137 MHz aeronautical band immediately above.',
                'Unlicensed FM stations (pirate radio) often occupy vacant channels or interfere with licensed broadcasters.'
            ],
            'key_points' => [
                'Standard FM Stereo emission class code is 200KF8E (or 256KF8E).',
                'The upper FM boundary (108 MHz) borders the VOR/ILS aeronautical navigation band (108–117.975 MHz).',
                'Field measurements cover center frequency, occupied bandwidth (OBW), deviation, and transmit power.'
            ]
        ],
        [
            'id' => 'satelit-gso-ngso',
            'cat' => 'teknologi',
            'category' => 'Technology & Infrastructure',
            'icon' => 'fa-satellite',
            'badge' => 'GSO & NGSO (LEO/MEO)',
            'title' => 'Satellite Communications & Satellite Frequency Bands',
            'summary' => 'Geostationary (GSO) and Non-Geostationary (LEO/MEO) orbit telecom infrastructure serving remote and maritime regions.',
            'relevance' => 'PFR supervises earth stations (VSAT/Gateways), C-Band vs 5G coexistence, and potential satellite interference.',
            'reference' => 'ITU-R S-Series; C, Ku, Ka-Bands',
            'details' => [
                'GSO satellites orbit ~35,786 km above the equator, appearing stationary from Earth. NGSO satellites (e.g., LEO constellations at 500–1,200 km) move rapidly and deliver very low latency.',
                'Key satellite bands: C-Band (4/6 GHz — rain-resilient, widely used in tropical regions), Ku-Band (12/14 GHz — smaller antennas), and Ka-Band (20/30 GHz — very high capacity, rain-sensitive).',
                'Fixed and Earth Stations in Motion (ESIM) must comply with national licensing and spectrum coordination rules.'
            ],
            'key_points' => [
                'C-Band (3.4–4.2 GHz) faces coexistence challenges between satellite services and IMT/5G in certain sub-bands.',
                'LEO/NGSO systems require EPFD coordination to avoid interfering with GSO satellite networks.',
                'Gateway earth station terminals have technical parameters supervised by the regulator.'
            ]
        ],
        [
            'id' => 'propagasi-hf',
            'cat' => 'spektrum',
            'category' => 'Spectrum & Propagation',
            'icon' => 'fa-earth-asia',
            'badge' => '3 – 30 MHz • Sky Wave',
            'title' => 'Radio Wave Propagation & the HF Band',
            'summary' => 'Propagation mechanisms (ground wave, sky wave, space wave) and the unique ability of HF waves to refract off the ionosphere.',
            'relevance' => 'In Kalimantan, HF monitoring is vital for river/maritime navigation safety, long-range aviation, and emergency communications.',
            'reference' => 'ITU-R P-Series (Propagation); HF Band 3–30 MHz',
            'details' => [
                'Ground Waves follow Earth’s curvature at low frequencies (LF/MF). Sky Waves refract off the ionosphere in the HF band (3–30 MHz), enabling thousands of kilometers of range.',
                'Space Waves (Line of Sight) dominate at VHF and above (30 MHz – GHz), traveling in straight lines affected by antenna height and terrain.',
                'Solar activity and time of day (day vs night) govern the Maximum Usable Frequency (MUF) reflected by the ionosphere.'
            ],
            'key_points' => [
                'HF communications widely use SSB (Single Sideband, emission J3E) for power and bandwidth efficiency (~2.7 kHz).',
                'Nighttime HF frequencies are generally lower than daytime due to changes in ionospheric density.',
                'HF remains a critical backup backbone during natural disasters when cellular networks fail.'
            ]
        ],
        [
            'id' => 'interferensi-radio',
            'cat' => 'spektrum',
            'category' => 'Spectrum & Propagation',
            'icon' => 'fa-bolt',
            'badge' => 'Harmful Interference',
            'title' => 'Types of Radio Frequency Interference',
            'summary' => 'Technical understanding of interference causes: co-channel, adjacent-channel, intermodulation, harmonics, and spurious emissions.',
            'relevance' => 'Identifying interference signatures speeds up root-cause isolation by PFR teams using spectrum analyzers.',
            'reference' => 'ITU Radio Regulations Article 1 & Article 15; ITU-R SM.1139',
            'details' => [
                'Co-Channel Interference: Two transmitters operating on the same frequency with overlapping coverage areas.',
                'Adjacent-Channel Interference: Transmitter energy spilling into neighboring channels due to excess bandwidth or poor receiver selectivity.',
                'Intermodulation (IMD): Mixing of two or more strong signals in non-linear components (corroded connectors, saturated amplifiers, metal fences) generating new frequencies (e.g., 2f1 - f2).',
                'Harmonic & Spurious: Integer multiples of the fundamental frequency (2f, 3f) or unwanted out-of-band emissions that should be attenuated by filters.'
            ],
            'key_points' => [
                'Passive Intermodulation (PIM) frequently occurs on multi-antenna BTS towers with aging connectors.',
                'Spurious emissions near 108 MHz pose severe risks to Aeronautical Airband safety.',
                'Analyzing spectral patterns (bandwidth, periodicity, harmonics) narrows down the interfering device type.'
            ]
        ],
        [
            'id' => 'kelas-emisi',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-code',
            'badge' => 'ITU Emission Code',
            'title' => 'Reading Radio Emission Classes (Example: 200KF8E)',
            'summary' => 'International ITU notation describing necessary bandwidth, modulation type, nature of modulating signal, and transmitted information type.',
            'relevance' => 'Emission classes are listed in ISR records and verified by PFR against live signals on monitoring receivers.',
            'reference' => 'ITU Radio Regulations Appendix 1 (Classification of Emissions)',
            'details' => [
                'The code starts with 4 characters for necessary bandwidth (e.g., 200K = 200 kHz, 16K0 = 16 kHz, 2K70 = 2.7 kHz) followed by at least 3 classification characters.',
                '1st Character (Carrier Modulation): A = Amplitude (AM), F = Frequency (FM), G = Phase (PM), J = SSB Suppressed Carrier, D = Amplitude & Angle (QAM).',
                '2nd Character (Modulating Signal): 1 = Single digital channel without subcarrier, 2 = Single digital with subcarrier, 3 = Single analog, 7 = Two+ digital, 8 = Two+ analog.',
                '3rd Character (Information Type): A = Aural telegraphy, B = Automatic telegraphy, C = Facsimile, D = Data/telemetry, E = Telephony (voice/broadcast), W = Combination.'
            ],
            'key_points' => [
                '16K0F3E = Conventional analog FM voice radio (handheld/mobile rig) with 16 kHz bandwidth.',
                '200KF8E = FM stereo broadcasting (multiplexed analog audio) with 200 kHz bandwidth.',
                '2K70J3E = HF Single Sideband (SSB) voice communication with 2.7 kHz bandwidth.'
            ]
        ],
        [
            'id' => 'airband-safety',
            'cat' => 'lapangan',
            'category' => 'PFR Field Engineering',
            'icon' => 'fa-plane-up',
            'badge' => '108 – 137 MHz • Safety of Life',
            'title' => 'Aviation Band (Airband) & Maritime Protection',
            'summary' => 'Highest-priority handling of interference in aeronautical navigation/communication bands (108–137 MHz) and maritime safety (GMDSS).',
            'relevance' => 'Interference reports from AirNav/Airports require immediate PFR rapid response as they involve safety of life.',
            'reference' => 'ITU RR Article 4.10 (Safety Services); ICAO Annex 10',
            'details' => [
                'The 108–117.975 MHz band supports precision aircraft navigation (VOR and ILS Localizer) during landing. The 118–137 MHz band carries VHF voice communications between pilots and ATC using AM (A3E).',
                'In maritime operations, VHF Channel 16 (156.800 MHz) and HF/MF distress frequencies (2182 kHz, 4125 kHz, DSC) must remain clear for distress calls.',
                'Common interference sources include faulty FM transmitters, leaking cable TV/CCTV lines, poor switching power supplies, and illegal maritime radios.'
            ],
            'key_points' => [
                'Safety-of-life services must never suffer interference under any circumstances.',
                'Airband uses AM (A3E) so weaker signals remain audible to ATC without FM capture effect.',
                'PFR teams conduct routine monitoring around airports and seaports.'
            ]
        ],
        [
            'id' => 'direction-finding',
            'cat' => 'lapangan',
            'category' => 'PFR Field Engineering',
            'icon' => 'fa-location-crosshairs',
            'badge' => 'AOA • TDOA • Triangulation',
            'title' => 'Direction Finding (DF) & Signal Source Tracking',
            'summary' => 'Methods for determining bearing and coordinates of illegal transmitters or interference sources using AOA, TDOA, and directional antennas.',
            'relevance' => 'Core field skill for PFR officers in monitoring vans and on foot (homing) toward transmitter sites.',
            'reference' => 'ITU Handbook on Spectrum Monitoring',
            'details' => [
                'AOA (Angle of Arrival / Watson-Watt / Interferometer): Measures signal arrival angles from two or more locations (triangulation) to plot the transmitter intersection on a map.',
                'TDOA (Time Difference of Arrival): Uses at least 3 GPS-synchronized sensors to compute signal arrival time differences—highly effective for short digital/pulsed bursts.',
                'Homing (Close-Range Tracking): Uses portable spectrum analyzers with Yagi/Log-Periodic antennas while accounting for urban multipath reflections.'
            ],
            'key_points' => [
                'Account for building reflections (multipath) when taking bearings in urban areas.',
                'Combining Fixed Monitoring Stations and mobile vans accelerates interference localization.',
                'Always document coordinates, signal levels, and spectrum recordings as evidence.'
            ]
        ],
        [
            'id' => 'qos-okupansi',
            'cat' => 'lapangan',
            'category' => 'PFR Field Engineering',
            'icon' => 'fa-signal',
            'badge' => 'QoS & Spectrum Occupancy',
            'title' => 'Spectrum Occupancy Measurement & Cellular QoS Testing',
            'summary' => 'Evaluation methods for channel utilization density (occupancy) and field cellular Quality of Service (QoS) measurements.',
            'relevance' => 'Occupancy data informs spectrum efficiency evaluations, while QoS tests ensure service quality for the public.',
            'reference' => 'ITU-R SM.1880 (Spectrum Occupancy Measurement)',
            'details' => [
                'Spectrum Occupancy (Frequency Channel Occupancy / FCO & Frequency Band Occupancy / FBO) calculates the percentage of time a channel exceeds a threshold during observation.',
                'Cellular QoS radio parameters include RSRP (Reference Signal Received Power, ideal > -95 dBm), RSRQ, and SINR (signal-to-interference-plus-noise ratio).',
                'Service tests also measure download/upload throughput, latency (ping), and voice/data setup success rates.'
            ],
            'key_points' => [
                'Setting the proper threshold is crucial so background noise is not counted as occupancy.',
                'High SINR enables higher modulation (64QAM/256QAM) and faster user throughput.',
                'Measurement results are compiled into Balmon technical monitoring reports.'
            ]
        ],
        [
            'id' => 'wifi-iot-srd',
            'cat' => 'teknologi',
            'category' => 'Technology & Infrastructure',
            'icon' => 'fa-wifi',
            'badge' => '2.4 / 5 / 6 GHz • Sub-1 GHz',
            'title' => 'Wi-Fi 6/6E, IoT (LoRaWAN/NB-IoT) & Class-Licensed Devices',
            'summary' => 'Low-power wireless technologies such as next-gen Wi-Fi and IoT operating in class-licensed or cellular bands.',
            'relevance' => 'PFR monitors EIRP power limits and frequency compliance of class-licensed devices to prevent spillover into licensed services.',
            'reference' => 'Indonesian Short Range Devices (SRD) & RLAN Regulations',
            'details' => [
                'Wi-Fi operates in 2.4 GHz and 5 GHz ISM bands, with Wi-Fi 6E/7 expanding into 6 GHz for Low Power Indoor (LPI) use.',
                'IoT LPWAN spans licensed cellular bands (NB-IoT, LTE-M) and class-licensed sub-1 GHz bands (LoRaWAN at 920–923 MHz in Indonesia).',
                'Class-licensed devices must obey duty cycle and maximum power limits so thousands of devices can share spectrum harmoniously.'
            ],
            'key_points' => [
                'Indonesia’s LoRaWAN band is designated at 920–923 MHz (AS923-2) with strict technical limits.',
                'High-power outdoor 5 GHz Wi-Fi can interfere with 5.6 GHz weather radar if DFS is disabled.',
                'Dynamic Frequency Selection (DFS) must remain active in designated 5 GHz sub-bands.'
            ]
        ],
        [
            'id' => 'amplitude-modulation',
            'cat' => 'spektrum',
            'category' => 'Spectrum & Propagation',
            'icon' => 'fa-wave-square',
            'badge' => 'AM • A3E & J3E (SSB)',
            'title' => 'Amplitude Modulation (AM) & Single Sideband (SSB)',
            'summary' => 'Modulation where carrier amplitude varies with the information signal, widely used in MW/SW broadcast, HF, and Airband.',
            'relevance' => 'PFR monitors AM/SSB signals on HF and Airband (118–137 MHz), including modulation index and sideband emissions.',
            'reference' => 'ITU Radio Regulations Appendix 1; ITU-R SM.328',
            'details' => [
                'In conventional AM (DSB-FC / A3E), carrier frequency stays constant while amplitude varies with audio, producing carrier, USB, and LSB spanning ~2 × f_max.',
                'For HF power/spectrum efficiency, SSB Suppressed Carrier (J3E) transmits only one sideband (USB or LSB) without carrier, narrowing bandwidth to ~2.7 kHz.',
                'VHF Airband (118–137 MHz) intentionally uses AM (A3E) because it lacks FM’s capture effect—weak simultaneous transmissions remain audible to ATC.'
            ],
            'key_points' => [
                'Ideal AM modulation index is ≤ 100% (0 < m ≤ 1); over-modulation causes distortion and adjacent-channel splatter.',
                'A3E = AM Double Sideband Full Carrier (MW/SW & Airband); J3E = SSB Suppressed Carrier (HF Maritime/Land).',
                'AM signals are more susceptible to atmospheric noise and electrical interference than FM.'
            ]
        ],
        [
            'id' => 'frequency-modulation',
            'cat' => 'spektrum',
            'category' => 'Spectrum & Propagation',
            'icon' => 'fa-broadcast-tower',
            'badge' => 'FM • F3E & F8E',
            'title' => 'Frequency Modulation (FM) & Carson’s Bandwidth Rule',
            'summary' => 'Modulation varying instantaneous carrier frequency with signal amplitude, delivering clear audio and strong noise immunity.',
            'relevance' => 'PFR routinely measures peak frequency deviation (±75 kHz for FM broadcast, ±2.5/5 kHz for VHF/UHF) and occupied bandwidth.',
            'reference' => 'ITU-R BS.450; ITU-R SM.328 (Carson’s Rule)',
            'details' => [
                'In FM, carrier amplitude remains constant while instantaneous frequency shifts (deviation, Δf) proportionally to the modulating voltage.',
                'FM bandwidth is estimated via Carson’s Rule: BW ≈ 2 × (Δf + f_m). For Stereo FM Broadcast (Δf = 75 kHz, f_m with RDS ~57 kHz), bandwidth is ~200–256 kHz.',
                'FM exhibits the "Capture Effect," locking onto the strongest signal and suppressing weaker co-channel signals.'
            ],
            'key_points' => [
                'Narrowband FM (16K0F3E / 11K0F3E) is used in VHF/UHF handheld and mobile radios.',
                'Wideband FM (200KF8E) is used in 87.5–108 MHz FM broadcasting.',
                'Over-deviation widens the spectrum and risks interfering with adjacent channels or Airband.'
            ]
        ],
        [
            'id' => 'teknis-ukur-bandwidth',
            'cat' => 'lapangan',
            'category' => 'PFR Field Engineering',
            'icon' => 'fa-ruler-horizontal',
            'badge' => 'OBW 99% • x-dB • ITU-R SM.443',
            'title' => 'Bandwidth Measurement Techniques (OBW, x-dB & Necessary BW)',
            'summary' => 'Standard ITU field procedures for measuring emission bandwidth on a Spectrum Analyzer: Occupied Bandwidth (99%) and x-dB (-26 dB).',
            'relevance' => 'Mandatory parameter in technical station inspections and ISR compliance verification by PFR officers.',
            'reference' => 'ITU-R SM.328; ITU-R SM.443 (Bandwidth Measurement at Monitoring Stations)',
            'details' => [
                'The Radio Regulations distinguish Necessary Bandwidth (minimum required for transmission) from Occupied Bandwidth (OBW), where 0.5% of total mean power lies below the lower limit and 0.5% above the upper limit (99% power bandwidth).',
                'The x-dB method (typically -26 dB below peak/reference) measures frequency span between -26 dB points—fast in the field when adjacent channels are clear.',
                'Proper Spectrum Analyzer setup is vital: RBW typically 1%–3% of expected bandwidth, VBW ≥ 3× RBW, with RMS or Peak detector per modulation standard.'
            ],
            'key_points' => [
                'OBW 99% (β/2 = 0.5%) is the primary method under ITU RR Article 1.153.',
                'Excessively wide RBW artificially inflates measured bandwidth; too narrow RBW slows sweep time.',
                'Compare field OBW against the ISR emission class bandwidth (e.g., 16K0 = 16 kHz, 200K = 200 kHz).'
            ]
        ],
        [
            'id' => 'identifikasi-sinpo',
            'cat' => 'lapangan',
            'category' => 'PFR Field Engineering',
            'icon' => 'fa-clipboard-check',
            'badge' => 'SINPO Code • ITU-R SM.1135',
            'title' => 'Radio Signal Quality Assessment Using SINPO',
            'summary' => 'Standard ITU 5-parameter 1–5 scale reporting system (Signal, Interference, Noise, Propagation, Overall) for evaluating radio reception.',
            'relevance' => 'Used by PFR during aural monitoring, HF/FM station identification, and monitoring report compilation.',
            'reference' => 'ITU-R SM.1135 (SINPO and SINPFEMO Codes)',
            'details' => [
                'SINPO evaluates 5 components from 1 (worst) to 5 (best): S (Signal Strength), I (Interference), N (Noise), P (Propagation Disturbance/Fading), and O (Overall Merit).',
                'Example: SINPO 45444 means strong signal (4), no interference (5), slight noise (4), stable propagation (4), and good overall merit (4). "O" cannot exceed the lowest of S, I, N, or P.',
                'For detailed fixed/voice circuit monitoring, ITU also defines SINPFEMO adding fading frequency, modulation quality, and depth.'
            ],
            'key_points' => [
                'A score of 5 for I, N, P means NO interference/noise/fading (cleanest condition), while 1 means extreme degradation.',
                'SINPO is essential when logging international HF broadcasts or maritime/aviation voice clarity.',
                'Always record UTC time, frequency, monitoring location, and audio/call sign.'
            ]
        ],
        [
            'id' => 'kelas-stasiun-itu',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-tags',
            'badge' => 'Class of Station • ITU RR',
            'title' => 'Class of Station Codes in ITU Regulations',
            'summary' => 'Standard two-letter ITU Radio Regulations codes classifying radio station types and functions in frequency administration and ISR.',
            'relevance' => 'Class of station codes appear in ISR documents, SIMF, and ITU BR IFIC filings checked by PFR during verification.',
            'reference' => 'ITU Radio Regulations Appendix 4 & Preface to the IFL',
            'details' => [
                'ITU assigns two-letter symbols to distinguish each station’s role within a radiocommunication service.',
                'Fixed & Land Mobile: FX (Fixed Station — point-to-point like Microwave Link), FB (Base Station — BTS/repeater), ML (Land Mobile Station — handheld/vehicle rig).',
                'Broadcasting, Maritime, Aviation & Satellite: BC (Sound Broadcasting), BT (Television Broadcasting), FC (Coast Station), MS (Ship Station), FA (Aeronautical Station / ATC), MA (Aircraft Station), TC/EC (Satellite Earth Station).'
            ],
            'key_points' => [
                'FX = Fixed; FB = Base; ML = Land Mobile.',
                'BC = Sound Broadcast; BT = TV Broadcast; FC/MS = Coast/Ship; FA/MA = Aeronautical Ground/Aircraft.',
                'Knowing station classes helps PFR verify alignment between field equipment function and license purpose.'
            ]
        ],
        [
            'id' => 'callsign-identifikasi',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-id-card',
            'badge' => 'ITU RR Art. 19 • YBA–YBZ',
            'title' => 'Call Signs & Radio Transmission Identification',
            'summary' => 'International ITU rules requiring stations to transmit official identification and the call sign prefix blocks allocated to Indonesia.',
            'relevance' => 'Helps PFR identify country of origin, service type, and station legality during spectrum monitoring.',
            'reference' => 'ITU Radio Regulations Article 19 & Appendix 42',
            'details' => [
                'Under Article 19 of the ITU Radio Regulations, transmissions without clear identification or with false/misleading identities are prohibited. Stations must periodically transmit their call sign.',
                'International call sign blocks allocated to Indonesia are: JZA–JZZ, PKA–POZ, YBA–YBZ, 7AA–7IZ, and 8AA–8IZ.',
                'In Indonesian practice: YB–YH prefixes are used by Amateur Radio (ORARI); PK for aircraft registration; and dedicated formats for maritime coast/ship and broadcast stations.'
            ],
            'key_points' => [
                'Unidentified emissions are a primary indicator of illegal transmissions during monitoring.',
                'Prefixes JZ, PK–PO, YB, 7A–7I, and 8A–8I are Indonesia’s official ITU blocks.',
                'Modern maritime (AIS/DSC) and aviation (ADS-B/SELCAL) systems also use 9-digit MMSI or 24-bit ICAO addresses.'
            ]
        ],
        [
            'id' => 'fresnel-zone',
            'cat' => 'spektrum',
            'category' => 'Spectrum & Propagation',
            'icon' => 'fa-bullseye',
            'badge' => 'Line of Sight • Fresnel Zone',
            'title' => 'Fresnel Zone & Line of Sight (LoS) Clearance',
            'summary' => 'The 3D ellipsoidal region around the straight path between TX and RX antennas where at least 60% clearance is required to avoid attenuation.',
            'relevance' => 'During microwave link surveys or inspections, PFR evaluates antenna height and potential building/tree obstructions in the Fresnel Zone.',
            'reference' => 'ITU-R P.530 (Propagation data for terrestrial line-of-sight systems)',
            'details' => [
                'Even when two antennas have visual Line of Sight, radio waves propagate through a 3D ellipsoid volume known as the Fresnel Zone.',
                'If buildings, hills, or tree canopies intrude beyond 40% of the first Fresnel Zone (F1) radius, diffraction and reflection cause significant fading.',
                'The Fresnel radius depends on path length and frequency: lower frequencies or longer hops require wider clearance.'
            ],
            'key_points' => [
                'Microwave engineering requires at least 60% of the first Fresnel Zone to be obstacle-free.',
                'Reflections over water or flat terrain along the path can trigger multipath fading.',
                'Space or frequency diversity helps maintain reliability on long hops.'
            ]
        ],
        [
            'id' => 'komunikasi-maritim-gmdss',
            'cat' => 'regulasi_nasional',
            'category' => 'National Regulations',
            'icon' => 'fa-ship',
            'badge' => '156.8 MHz • Ch. 16 & GMDSS',
            'title' => 'Maritime Mobile Service, VHF Channel 16 & GMDSS',
            'summary' => 'International maritime distress and safety frequencies on VHF Maritime (156.800 MHz / Channel 16) and the GMDSS framework.',
            'relevance' => 'Balmon Samarinda actively monitors and enforces maritime bands given heavy vessel traffic on the Mahakam River and Makassar Strait.',
            'reference' => 'ITU RR Chapter VII & Appendix 18; SOLAS Chapter IV',
            'details' => [
                'GMDSS (Global Maritime Distress and Safety System) integrates satellite (Inmarsat/Iridium) and terrestrial (MF/HF and VHF Maritime) safety communications.',
                'VHF Channel 16 (156.800 MHz) and DSC Channel 70 (156.525 MHz) are reserved exclusively for distress, urgency, and safety traffic.',
                'Unauthorized maritime radios or signal leakage near ports and river corridors pose serious hazards to vessel navigation.'
            ],
            'key_points' => [
                'Channel 16 (156.8 MHz) must be kept clear of non-emergency traffic and illegal transmissions.',
                'Every vessel must hold a registered MMSI (Maritime Mobile Service Identity).',
                'AIS (Automatic Identification System) operates on 161.975 MHz and 162.025 MHz for vessel tracking.'
            ]
        ],
        [
            'id' => 'eirp-erp-dbm',
            'cat' => 'lapangan',
            'category' => 'PFR Field Engineering',
            'icon' => 'fa-gauge-high',
            'badge' => 'dBm • dBi • ERP vs EIRP',
            'title' => 'Understanding dBm, dBi, ERP, and EIRP in Measurements',
            'summary' => 'Logarithmic power and antenna gain units used by PFR to verify whether radiated transmitter power complies with ISR limits.',
            'relevance' => 'During FM, TV, and microwave inspections, PFR computes ERP/EIRP from TX power, feeder loss, and antenna gain.',
            'reference' => 'ITU-R V.574; Technical Station Measurement Guidelines',
            'details' => [
                'dBm expresses absolute power relative to 1 milliwatt (0 dBm = 1 mW; 30 dBm = 1 W; 60 dBm = 1 kW), turning multiplication into addition.',
                'EIRP (Effective Isotropic Radiated Power) = TX Power (dBm) − Cable/Connector Loss (dB) + Antenna Gain (dBi).',
                'ERP (Effective Radiated Power) uses a half-wave dipole reference (dBd), with EIRP (dBm) = ERP (dBm) + 2.15 dB.'
            ],
            'key_points' => [
                '+3 dB doubles the power; +10 dB multiplies power by 10.',
                'EIRP is 2.15 dB higher than ERP for the same radiation.',
                'Exceeding ISR EIRP/ERP limits illegally expands coverage and causes interference to neighboring areas.'
            ]
        ],
        [
            'id' => 'teknologi-5g-imt',
            'cat' => 'teknologi',
            'category' => 'Technology & Infrastructure',
            'icon' => 'fa-bolt-lightning',
            'badge' => '5G NR • Low / Mid / High Band',
            'title' => '5G NR Technology, Massive MIMO & IMT Spectrum',
            'summary' => 'Fifth-generation radio architecture (5G New Radio) featuring wide channels, Massive MIMO, and beamforming across Low, Mid, and mmWave bands.',
            'relevance' => 'PFR monitors IMT band readiness (2.3 GHz, 2.6 GHz, 3.5 GHz, and 700 MHz) to ensure interference-free 5G deployment.',
            'reference' => 'ITU-R M.2083 (IMT-2020); 3GPP TS 38.101',
            'details' => [
                '5G NR targets three primary use cases: eMBB (ultra-high throughput), URLLC (ultra-reliable low latency), and mMTC (massive IoT connectivity).',
                '5G spectrum spans three layers: Low-band (<1 GHz, wide coverage), Mid-band (1–6 GHz like 2.3 & 3.5 GHz, capacity-coverage balance), and High-band/mmWave (>24 GHz, extreme capacity).',
                'Active Massive MIMO antennas enable beamforming—directing focused beams to users for higher efficiency and lower interference.'
            ],
            'key_points' => [
                'TDD dominates 5G Mid-band, making inter-operator frame synchronization critical.',
                'Unsynchronized TDD networks can cause severe cross-slot interference.',
                'Field 5G testing requires analyzers capable of SSB/5G NR demodulation.'
            ]
        ],
        [
            'id' => 'izin-amatir-krapi',
            'cat' => 'regulasi_nasional',
            'category' => 'National Regulations',
            'icon' => 'fa-walkie-talkie',
            'badge' => 'IAR (ORARI) & IKRAP (RAPI)',
            'title' => 'Amateur Radio (IAR) & Citizen Band (IKRAP) Supervision',
            'summary' => 'Differences in allocation, frequency bands, and rules between Amateur Radio (ORARI) and Citizen Band Radio (RAPI).',
            'relevance' => 'PFR guides and enforces community/amateur radio users so they stay within authorized bands and non-commercial rules.',
            'reference' => 'Ministerial Reg. No. 17/2018 on Amateur Radio & KRAP',
            'details' => [
                'IAR (Amateur Radio License) is granted to individuals (ORARI members) across Siaga, Penggalang, and Penegak tiers for technical experimentation, emergency comms, and self-training.',
                'IKRAP (Citizen Band License) is granted to RAPI members for community social communication in HF (26.965–27.405 MHz / 11m) and VHF (142.000–143.600 MHz).',
                'Both IAR and IKRAP strictly prohibit commercial broadcasting, music entertainment, or operating outside official band plans.'
            ],
            'key_points' => [
                'IAR holders use YB/YC/YD/YE/YF/YG/YH call signs; IKRAP holders use JZ prefixes.',
                'During disasters, ORARI and RAPI serve as strategic emergency communication partners.',
                'Excessive power amplifiers (boosters) frequently cause TV/radio interference in nearby neighborhoods.'
            ]
        ],
        [
            'id' => 'smfr-sensor-tetap',
            'cat' => 'lapangan',
            'category' => 'PFR Field Engineering',
            'icon' => 'fa-tower-broadcast',
            'badge' => 'SMFR • Fixed & Mobile Stations',
            'title' => 'Fixed & Mobile Radio Frequency Monitoring Systems (SMFR)',
            'summary' => 'Automated spectrum monitoring network (Fixed Monitoring Stations) and mobile monitoring vans for 24/7 spectrum supervision.',
            'relevance' => 'Balmon operators and PFR officers operate fixed and mobile stations to track band occupancy and localize illegal transmitters.',
            'reference' => 'ITU-R Handbook on Spectrum Monitoring (Latest Edition)',
            'details' => [
                'Fixed Monitoring Stations are strategically sited at elevated or spectrum-dense locations for 24/7 spectrum recording, parameter measurement, and remote bearing (DF).',
                'Mobile Monitoring Stations (monitoring vans) carry telescopic masts, high-sensitivity receivers, and mobile DF systems to drive directly to interference areas.',
                'Integrating multiple fixed stations enables remote TDOA/AOA geolocation before field teams dispatch for physical enforcement.'
            ],
            'key_points' => [
                'Antenna and receiver calibration must be maintained for legally valid technical evidence.',
                'Remote monitoring accelerates initial triage before deploying field teams.',
                'Historical spectrum logs help distinguish intermittent interference from continuous emitters.'
            ]
        ]
    ];
}
