import React, { useEffect, useState, memo } from 'react';
import { useDispatch, useSelector } from 'react-redux';
import { router, usePage } from '@inertiajs/react';
import toast from 'react-hot-toast';
import { motion, AnimatePresence } from 'framer-motion';
import LeftPanel from './LeftPanel';
import RightPanel from './RightPanel';
import {
  setMeshes,
  setActiveMesh,
  updateMeshStates,
  updateMeshProp,
  addDecal,
  updateDecal,
  removeDecal,
  setSelectedDecalId,
  setRoster,
  setGlobalPattern,
  setLightingPreset,
  setMaterialFinish,
  setMouseFollow,
  setView
} from './builderSlice';
import { saveDesign } from '../../store/savedDesignSlice';

const Builder = memo(() => {
  const dispatch = useDispatch();
  const { props: pageProps } = usePage();
  const [isHUDVisible, setIsHUDVisible] = useState(true);
  const [saveModalOpen, setSaveModalOpen] = useState(false);
  const [saveName, setSaveName] = useState('');
  const { isAuthenticated } = useSelector((state) => state.auth);
  const isUserAuthenticated = isAuthenticated || !!pageProps.auth?.user || !!pageProps.auth?.dealer;
  
  const {
    selectedDesign: design,
    primaryColor, primaryIsGrad, primaryColor2,
    secondaryColor, secondaryIsGrad, secondaryColor2,
    thirdColor, thirdIsGrad, thirdColor2,
    globalPattern, lightingPreset, materialFinish, mouseFollow,
    meshes, activeMesh, meshStates, decals, selectedDecalId, roster
  } = useSelector((state) => state.builder);

  const initialColors = {
    primary: { color: primaryColor, isGrad: primaryIsGrad, color2: primaryColor2 },
    secondary: { color: secondaryColor, isGrad: secondaryIsGrad, color2: secondaryColor2 },
    third: { color: thirdColor, isGrad: thirdIsGrad, color2: thirdColor2 }
  };

  // Handle Navbar Events
  useEffect(() => {
    const handleResetAll = () => {
      const resetStates = {};
      Object.keys(meshStates).forEach(meshId => {
        const m = meshes.find(mesh => mesh.id === meshId);
        if (m) {
          let type = 'Body';
          if (m.display.includes('Neck')) type = 'Neck';
          else if (m.display.includes('Sleeve')) type = m.display.includes('R') ? 'R_Sleeve' : 'L_Sleeve';
          else if (m.display.includes('Front')) type = 'Front';
          else if (m.display.includes('Back')) type = 'Back';

          const colorKey = design.mapping[type] || design.mapping['Body'] || 'primary';
          const config = initialColors[colorKey];

          resetStates[meshId] = {
            color: config.color,
            isGrad: config.isGrad,
            grad1: config.color2,
            grad2: config.color,
            pColor: '#ffffff',
            pUrl: null
          };
        }
      });
      dispatch(updateMeshStates(resetStates));
      window.dispatchEvent(new CustomEvent('eay:resetCamera'));
    };

    const handleSave = () => {
      if (!isUserAuthenticated) {
        toast.error('Please sign in to save your custom design!', { icon: '🔐' })
        router.visit('/auth')
        return
      }

      setSaveName(design.name || "My Custom Design");
      setSaveModalOpen(true);
    };

    const handleToggleHUD = () => {
      setIsHUDVisible(prev => !prev);
    };

    window.addEventListener('eay:resetAll', handleResetAll);
    window.addEventListener('eay:save', handleSave);
    window.addEventListener('eay:toggleHUD', handleToggleHUD);
    
    return () => {
      window.removeEventListener('eay:resetAll', handleResetAll);
      window.removeEventListener('eay:save', handleSave);
      window.removeEventListener('eay:toggleHUD', handleToggleHUD);
    };
  }, [dispatch, meshStates, meshes, design, initialColors, globalPattern, materialFinish, lightingPreset, isUserAuthenticated]);

  const handleMeshesDetected = (meshList) => {
    dispatch(setMeshes(meshList));
    if (meshList.length > 0 && !activeMesh) {
      dispatch(setActiveMesh(meshList[0].id));
    }

    const nextStates = {};
    meshList.forEach(m => {
      if (!meshStates[m.id]) {
        let type = 'Body';
        if (m.display.includes('Neck')) type = 'Neck';
        else if (m.display.includes('Sleeve')) type = m.display.includes('R') ? 'R_Sleeve' : 'L_Sleeve';
        else if (m.display.includes('Front')) type = 'Front';
        else if (m.display.includes('Back')) type = 'Back';

        const colorKey = design.mapping[type] || design.mapping['Body'] || 'primary';
        const config = initialColors[colorKey];

        nextStates[m.id] = {
          color: config.color,
          isGrad: config.isGrad,
          grad1: config.color2,
          grad2: config.color,
          pColor: '#ffffff',
          pUrl: null
        };
      }
    });

    if (Object.keys(nextStates).length > 0) {
      dispatch(updateMeshStates(nextStates));
    }
  };

  const confirmSave = () => {
    if (!saveName.trim()) {
      toast.error('Please enter a valid name for your design.');
      return;
    }
    
    setSaveModalOpen(false);
    const toastId = toast.loading('Saving custom design to your profile...')

    dispatch(saveDesign({
      name: saveName.trim(),
      model_name: design.name || 'jersey',
      design_data: { meshStates, decals, globalPattern, materialFinish, lightingPreset },
      thumbnail: design.thumbnail || 'https://images.unsplash.com/photo-1551280857-2b9bbe52acf4?w=600&h=400&fit=crop&q=80'
    }))
      .unwrap()
      .then((data) => {
        toast.success(data.message || 'Design saved successfully!', { id: toastId, icon: '🎨' })
      })
      .catch((err) => {
        toast.error(err || 'Failed to save design. Please try again.', { id: toastId })
      })
  };

  if (!design) return <div className="p-20 text-center font-bold text-gray-400">Loading Design...</div>;

  return (
    <div className="flex-1 flex flex-col md:flex-row bg-white relative h-full min-h-0 overflow-hidden" style={{ minWidth: 0 }}>
      {/* ── Left Viewport & Component Dock ── */}
      <div className="flex-1 min-h-[350px] md:min-h-0 min-w-0 overflow-hidden">
        <LeftPanel
          modelUrl={design.modelUrl}
          meshes={meshes}
          activeMesh={activeMesh}
          setActiveMesh={(id) => dispatch(setActiveMesh(id))}
          meshStates={meshStates}
          onMeshesDetected={handleMeshesDetected}
          decals={decals}
          selectedDecalId={selectedDecalId}
          setSelectedDecalId={(id) => dispatch(setSelectedDecalId(id))}
          updateDecal={(id, updates) => dispatch(updateDecal({ id, updates }))}
          removeDecal={(id) => dispatch(removeDecal(id))}
          globalPattern={globalPattern}
          materialFinish={materialFinish}
          lightingPreset={lightingPreset}
          mouseFollow={mouseFollow}
          isHUDVisible={isHUDVisible}
        />
      </div>

      {/* ── Right Panel (Workstation) ── */}
      <div className={`transition-all duration-500 ease-in-out border-l border-gray-100 bg-white flex-shrink-0
        ${isHUDVisible ? 'w-full md:w-[420px] flex-1 md:flex-none md:h-full opacity-100' : 'w-0 h-0 opacity-0 translate-x-full overflow-hidden border-none'}`}>
        <RightPanel
          activeMesh={activeMesh}
          meshStates={meshStates}
          updateMeshProp={(meshId, prop, val) => dispatch(updateMeshProp({ meshId, prop, val }))}
          decals={decals}
          selectedDecalId={selectedDecalId}
          setSelectedDecalId={(id) => dispatch(setSelectedDecalId(id))}
          addDecal={(type, text, imageUrl) => dispatch(addDecal({ type, text, imageUrl }))}
          updateDecal={(id, updates) => dispatch(updateDecal({ id, updates }))}
          removeDecal={(id) => dispatch(removeDecal(id))}
          globalPattern={globalPattern}
          setGlobalPattern={(val) => dispatch(setGlobalPattern(val))}
          lightingPreset={lightingPreset}
          setLightingPreset={(val) => dispatch(setLightingPreset(val))}
          materialFinish={materialFinish}
          setMaterialFinish={(val) => dispatch(setMaterialFinish(val))}
          mouseFollow={mouseFollow}
          setMouseFollow={(val) => dispatch(setMouseFollow(val))}
          roster={roster}
          setRoster={(val) => dispatch(setRoster(val))}
        />
      </div>

      {/* Cinematic View Helper */}
      {!isHUDVisible && (
        <div className="absolute bottom-4 left-1/2 -translate-x-1/2 pointer-events-none fade-up flex flex-col items-center">
           <span className="text-[8px] font-semibold text-gray-400 uppercase tracking-[1em] mb-1">Cinematic Mode</span>
           <div className="w-12 h-0.5 bg-blue-600/30" />
        </div>
      )}

      {/* Save Modal */}
      <AnimatePresence>
        {saveModalOpen && (
          <>
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              onClick={() => setSaveModalOpen(false)}
              className="fixed inset-0 bg-black/40 backdrop-blur-sm z-[200]"
            />
            <motion.div
              initial={{ opacity: 0, scale: 0.95, y: 20 }}
              animate={{ opacity: 1, scale: 1, y: 0 }}
              exit={{ opacity: 0, scale: 0.95, y: 20 }}
              className="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-md bg-white rounded-2xl shadow-2xl z-[201] overflow-hidden"
            >
              <div className="p-7">
                <h3 className="text-xl font-bold text-slate-800 mb-2 tracking-tight">Save Custom Design</h3>
                <p className="text-sm text-slate-500 mb-6 font-medium">Enter a name for your design so you can easily find it later in your portfolio.</p>
                
                <input
                  type="text"
                  value={saveName}
                  onChange={(e) => setSaveName(e.target.value)}
                  placeholder="e.g. Home Kit 2026"
                  className="w-full px-4 py-3.5 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#4F46E5]/20 focus:border-[#4F46E5] transition-all mb-8 font-medium text-slate-800"
                  autoFocus
                  onKeyDown={(e) => {
                    if (e.key === 'Enter') confirmSave();
                    if (e.key === 'Escape') setSaveModalOpen(false);
                  }}
                />
                
                <div className="flex gap-3 justify-end">
                  <button
                    onClick={() => setSaveModalOpen(false)}
                    className="px-5 py-2.5 rounded-xl font-semibold text-slate-500 hover:bg-gray-100 hover:text-slate-800 transition-colors"
                  >
                    Cancel
                  </button>
                  <button
                    onClick={confirmSave}
                    className="px-6 py-2.5 rounded-xl font-semibold bg-[#4F46E5] text-white hover:bg-[#4338ca] shadow-lg shadow-indigo-200 hover:shadow-xl transition-all"
                  >
                    Save to Portfolio
                  </button>
                </div>
              </div>
            </motion.div>
          </>
        )}
      </AnimatePresence>
    </div>
  );
});

export default Builder;
