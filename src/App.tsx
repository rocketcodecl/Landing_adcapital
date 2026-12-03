/**
 * @license
 * SPDX-License-Identifier: Apache-2.0
 */

import { useEffect, useState } from 'react';
import { BrokerAndContact } from './components/BrokerAndContact';
import { FloorPlanExplorer } from './components/FloorPlanExplorer';
import { Footer } from './components/Footer';
import { HeroVideo } from './components/HeroVideo';
import { InteriorGallery } from './components/InteriorGallery';
import { LocationConnectivity } from './components/LocationConnectivity';
import { Navbar } from './components/Navbar';
import { PropertyPresentation } from './components/PropertyPresentation';
import { SurfacesSpecs } from './components/SurfacesSpecs';
import {
  captureAndPersistAttribution,
  loadTrackingTags,
  type PublicTrackingConfig,
} from './lib/campaignTracking';

const DEFAULT_TRACKING_CONFIG: PublicTrackingConfig = {
  oficinaId: 'burgos-80-1101',
  metaPixelId: '',
  linkedinPartnerId: '',
  googleTagId: '',
};

export default function App() {
  const [mapsQuotaExceeded, setMapsQuotaExceeded] = useState(false);
  const [trackingConfig, setTrackingConfig] = useState<PublicTrackingConfig>(
    DEFAULT_TRACKING_CONFIG
  );

  useEffect(() => {
    const onQuotaExceeded = () => setMapsQuotaExceeded(true);
    window.addEventListener('gmp-quota-exceeded', onQuotaExceeded);
    return () =>
      window.removeEventListener('gmp-quota-exceeded', onQuotaExceeded);
  }, []);

  useEffect(() => {
    captureAndPersistAttribution();

    let cancelled = false;
    fetch('/api/tracking-config')
      .then((res) => (res.ok ? res.json() : null))
      .then((data: PublicTrackingConfig | null) => {
        if (cancelled || !data) return;
        setTrackingConfig(data);
        loadTrackingTags(data);
      })
      .catch(() => {
        // Fallback safely if tracking config endpoint is unavailable
      });

    return () => {
      cancelled = true;
    };
  }, []);

  return (
    <div className="min-h-screen bg-[#F5F4F0] text-[#111210]">
      {mapsQuotaExceeded && (
        <div className="bg-amber-50 border-b border-amber-200 text-amber-900 px-4 py-2.5 text-xs md:text-sm text-center sticky top-0 z-50 shadow-sm">
          <span>
            Google Maps Platform quota reached. If you are the app owner, visit{' '}
            <a
              href="https://developers.google.com/maps/ai/ai-studio?utm_campaign=gmp_mcp_codeassist_v1_aistudio#quota_exceeded_errors"
              target="_blank"
              rel="noopener noreferrer"
              className="underline font-semibold text-amber-950 hover:text-amber-800"
            >
              maps developer site
            </a>{' '}
            for instructions to update your account.
          </span>
        </div>
      )}
      <Navbar />
      <main>
        <HeroVideo />
        <PropertyPresentation />
        <SurfacesSpecs />
        <InteriorGallery />
        <FloorPlanExplorer />
        <LocationConnectivity />
        <BrokerAndContact trackingConfig={trackingConfig} />
      </main>
      <Footer />
    </div>
  );
}
